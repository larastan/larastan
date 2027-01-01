<?php

declare(strict_types=1);

namespace Larastan\Larastan\Properties;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use Larastan\Larastan\Concerns;
use Larastan\Larastan\Reflection\ReflectionHelper;
use Larastan\Larastan\Support\CollectionHelper;
use Larastan\Larastan\Support\DynamicRelationHelper;
use PHPStan\Analyser\DeclarationDependencyTracker;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\PropertiesClassReflectionExtension;
use PHPStan\Reflection\PropertyReflection;
use PHPStan\Type\Accessory\AccessoryNumericStringType;
use PHPStan\Type\BooleanType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerRangeType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\IntersectionType;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeTraverser;
use PHPStan\Type\UnionType;

use function array_key_exists;
use function count;
use function preg_match_all;
use function str_ends_with;
use function substr;

use const PREG_OFFSET_CAPTURE;
use const PREG_SET_ORDER;

/** @internal */
#[AutowiredService]
final class ModelRelationsExtension implements PropertiesClassReflectionExtension
{
    use Concerns\HasContainer;

    public function __construct(
        private CollectionHelper $collectionHelper,
        private DynamicRelationHelper $dynamicRelationHelper,
        private ModelPropertyHelper $modelPropertyHelper,
        private ModelCastHelper $modelCastHelper,
        private DeclarationDependencyTracker $declarationDependencyTracker,
    ) {
    }

    /** @var array<string, bool> */
    private array $hasPropertyCache = [];

    public function hasProperty(ClassReflection $classReflection, string $propertyName): bool
    {
        if (! $classReflection->is(Model::class)) {
            return false;
        }

        $cacheKey = $classReflection->getCacheKey() . '-' . $propertyName;

        if (array_key_exists($cacheKey, $this->hasPropertyCache)) {
            return $this->hasPropertyCache[$cacheKey];
        }

        return $this->hasPropertyCache[$cacheKey] = $this->resolveHasProperty($classReflection, $propertyName);
    }

    private function resolveHasProperty(ClassReflection $classReflection, string $propertyName): bool
    {
        if (ReflectionHelper::hasPropertyTag($classReflection, $propertyName)) {
            return false;
        }

        return $this->findRelationType($classReflection, $propertyName) !== null
            || $this->getAggregateType($classReflection, $propertyName) !== null;
    }

    /** What the first of the given methods that is a relation returns. */
    private function findRelationType(ClassReflection $classReflection, string ...$methodNames): Type|null
    {
        foreach ($methodNames as $methodName) {
            if ($classReflection->hasNativeMethod($methodName)) {
                $returnType = $classReflection->getNativeMethod($methodName)->getVariants()[0]->getReturnType();

                if ((new ObjectType(Relation::class))->isSuperTypeOf($returnType)->yes()) {
                    return $returnType;
                }

                continue;
            }

            if (! $this->dynamicRelationHelper->hasRelation($classReflection, $methodName)) {
                continue;
            }

            // A resolver whose type cannot be inferred, like an untyped first-class callable, can still return a relation.
            $returnType = $this->dynamicRelationHelper->getReturnType($classReflection, $methodName);

            if (! (new ObjectType(Relation::class))->isSuperTypeOf($returnType)->no()) {
                return $returnType;
            }
        }

        return null;
    }

    /** The type of an attribute added by withCount(), withExists(), withSum(), withAvg(), withMin() or withMax(). */
    private function getAggregateType(ClassReflection $classReflection, string $propertyName): Type|null
    {
        if (str_ends_with($propertyName, '_count')) {
            $relationName = Str::before($propertyName, '_count');

            if ($this->findRelationType($classReflection, Str::camel($relationName), $relationName) !== null) {
                return IntegerRangeType::createAllGreaterThanOrEqualTo(0);
            }
        }

        // Laravel names the attribute with Str::snake(), and an accessor with that name decides its type.
        if (
            Str::lower($propertyName) !== $propertyName
            || $this->modelPropertyHelper->hasAccessor($classReflection, $propertyName, strictGenerics: false)
        ) {
            return null;
        }

        if (str_ends_with($propertyName, '_exists')) {
            $relationName = Str::beforeLast($propertyName, '_exists');

            if ($this->findRelationType($classReflection, Str::camel($relationName), $relationName) !== null) {
                return new BooleanType();
            }
        }

        // The names of the relation and the column can contain a function too, so every split is tried.
        preg_match_all('/_(sum|avg|min|max)(?=_(.+))/', $propertyName, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

        foreach ($matches as [[, $offset], [$function], [$columnName]]) {
            $relationName  = substr($propertyName, 0, $offset);
            $relatedModels = $this->findRelationType($classReflection, Str::camel($relationName), $relationName)
                ?->getTemplateType(Relation::class, 'TRelatedModel')
                ->getObjectClassReflections() ?? [];

            if (count($relatedModels) !== 1) {
                continue;
            }

            // A file reading the attribute does not have to name the related model, so it depends on it, and on its table,
            // through this one.
            $this->declarationDependencyTracker->trackClassDependency($classReflection, $relatedModels[0]->getName());
            $this->modelPropertyHelper->trackModelTableDependency($classReflection, $relatedModels[0]);

            $type = $this->modelPropertyHelper->getColumnType($relatedModels[0], $columnName);

            if ($type === null) {
                continue;
            }

            // The driver decides how such a number is returned. SQLite returns a decimal of 10.00 as an integer.
            if ($function === 'sum' || $function === 'avg' || $type->isFloat()->yes()) {
                $type = TypeCombinator::union(
                    new FloatType(),
                    new IntegerType(),
                    TypeCombinator::intersect(new StringType(), new AccessoryNumericStringType()),
                );
            }

            $cast = $this->modelCastHelper->getCastForProperty($classReflection, $propertyName);

            if ($cast !== null) {
                $type = $this->modelCastHelper->getReadableType($cast, $type);
            }

            // The database returns null when there are no related rows.
            return TypeCombinator::addNull($type);
        }

        return null;
    }

    public function getProperty(ClassReflection $classReflection, string $propertyName): PropertyReflection
    {
        $aggregateType = $this->getAggregateType($classReflection, $propertyName);

        if ($aggregateType !== null) {
            return new ModelProperty($classReflection, $aggregateType, new NeverType(), false);
        }

        $returnType = $classReflection->getMethod($propertyName, new OutOfClassScope())
            ->getVariants()[0]
            ->getReturnType();

        $relationType = TypeTraverser::map($returnType, static function (Type $type, callable $traverse): Type {
            if ($type instanceof UnionType || $type instanceof IntersectionType) {
                return $traverse($type);
            }

            if (! (new ObjectType(Relation::class))->isSuperTypeOf($type)->yes()) {
                return $type;
            }

            return $type->getTemplateType(Relation::class, 'TResult');
        });

        $relationType = $this->collectionHelper->replaceCollectionsInType($relationType);

        return new ModelProperty($classReflection, $relationType, new NeverType(), false);
    }
}
