<?php

declare(strict_types=1);

namespace Larastan\Larastan\Support;

use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Iterator;
use IteratorAggregate;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MissingMethodFromReflectionException;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\ShouldNotHappenException;
use PHPStan\Type\BenevolentUnionType;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\IntersectionType;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StaticType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeTraverser;
use PHPStan\Type\UnionType;
use Traversable;

use function array_filter;
use function array_map;
use function array_values;
use function count;
use function in_array;
use function ltrim;
use function version_compare;

#[AutowiredService]
final class CollectionHelper
{
    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
        #[AutowiredParameter]
        private readonly bool $pivotTypesInCollections = false,
    ) {
    }

    public function determineGenericCollectionTypeFromType(Type $type): GenericObjectType|null
    {
        $classReflections = $type->getObjectClassReflections();

        if (count($classReflections) > 0) {
            if ((new ObjectType(Enumerable::class))->isSuperTypeOf($type)->yes()) {
                return $this->getTypeFromEloquentCollection($classReflections[0]);
            }

            if (
                (new ObjectType(Traversable::class))->isSuperTypeOf($type)->yes() ||
                (new ObjectType(IteratorAggregate::class))->isSuperTypeOf($type)->yes() ||
                (new ObjectType(Iterator::class))->isSuperTypeOf($type)->yes()
            ) {
                return $this->getTypeFromIterator($classReflections[0]);
            }
        }

        if (! $type->isArray()->yes()) {
            return new GenericObjectType(Collection::class, [$type->toArray()->getIterableKeyType(), $type->toArray()->getIterableValueType()]);
        }

        if ($type->isIterableAtLeastOnce()->no()) {
            return new GenericObjectType(Collection::class, [new BenevolentUnionType([new IntegerType(), new StringType()]), new MixedType()]);
        }

        return null;
    }

    /**
     * The collection type declared by the model's `CollectedBy` attribute or by the
     * return type of its `newCollection()` method, which can be a union or an intersection.
     */
    private function determineCollectionType(string $modelClassName): Type
    {
        try {
            $modelReflection     = $this->reflectionProvider->getClass($modelClassName);
            $newCollectionMethod = $modelReflection->getNativeMethod('newCollection');

            // The attribute is read by HasCollection::newCollection(), so it has no effect when that method is overridden.
            $newCollectionFileName = $newCollectionMethod->getDeclaringClass()->getNativeReflection()->getMethod('newCollection')->getFileName();

            if ($newCollectionFileName === $this->reflectionProvider->getClass(HasCollection::class)->getFileName()) {
                $collectionClassName = $this->findCollectedByClassName($modelReflection);

                if ($collectionClassName !== null) {
                    return new ObjectType($collectionClassName);
                }
            }

            return $newCollectionMethod->getVariants()[0]->getReturnType();
        } catch (MissingMethodFromReflectionException | ShouldNotHappenException) {
            return new ObjectType(EloquentCollection::class);
        }
    }

    /**
     * Mirrors HasCollection::resolveCollectionFromAttribute(), which only reads a positional argument.
     * Since Laravel 13.4, the parent classes are searched too, nearest first.
     */
    private function findCollectedByClassName(ClassReflection $modelReflection): string|null
    {
        // @phpstan-ignore ternary.alwaysTrue, ternary.alwaysFalse
        $classReflections = version_compare(LARAVEL_VERSION, '13.4.0', '>=')
            ? [$modelReflection, ...$modelReflection->getParents()]
            : [$modelReflection];

        foreach ($classReflections as $classReflection) {
            $attributes = array_values(array_filter(
                $classReflection->getNativeReflection()->getAttributes(),
                static fn ($attribute): bool => $attribute->getName() === CollectedBy::class,
            ));
            $expr       = ($attributes[0] ?? null)?->getArgumentsExpressions()[0] ?? null;

            if ($expr === null) {
                continue;
            }

            if ($expr instanceof ClassConstFetch && $expr->class instanceof Name) {
                return $expr->class->toString();
            }

            if ($expr instanceof String_) {
                return ltrim($expr->value, '\\');
            }

            return null;
        }

        return null;
    }

    public function determineCollectionClass(string $modelClassName, Type|null $modelType = null, Type|null $keyType = null): Type
    {
        $modelType ??= new ObjectType($modelClassName);

        return TypeTraverser::map($this->determineCollectionType($modelClassName), function (Type $type, callable $traverse) use ($modelType, $keyType): Type {
            if ($type instanceof UnionType || $type instanceof IntersectionType) {
                return $traverse($type);
            }

            // Members that are not collections keep their declared type arguments.
            if (! (new ObjectType(Enumerable::class))->isSuperTypeOf($type)->yes()) {
                return TypeTraverser::map($type, static fn (Type $type, callable $traverse): Type => $type instanceof StaticType ? $modelType : $traverse($type));
            }

            $classNames = $type->getObjectClassNames();

            if (count($classNames) !== 1) {
                return $type;
            }

            $collectionClassName  = $classNames[0];
            $collectionReflection = $this->reflectionProvider->getClass($collectionClassName);

            if ($collectionReflection->isGeneric()) {
                $typeMap = $collectionReflection->getActiveTemplateTypeMap();

                // Specifies key and value
                if ($typeMap->count() === 2) {
                    return new GenericObjectType($collectionClassName, [$keyType ?? new IntegerType(), $modelType]);
                }

                // Specifies only value
                if (($typeMap->count() === 1) && $typeMap->hasType('TModel')) {
                    return new GenericObjectType($collectionClassName, [$modelType]);
                }
            }

            // Not generic. So return the type as is
            return new ObjectType($collectionClassName);
        });
    }

    public function replaceCollectionsInType(Type $type): Type
    {
        if (! in_array(EloquentCollection::class, $type->getReferencedClasses(), true)) {
            return $type;
        }

        return TypeTraverser::map($type, function ($type, $traverse): Type {
            if ($type instanceof UnionType || $type instanceof IntersectionType) {
                return $traverse($type);
            }

            if (! (new ObjectType(EloquentCollection::class))->isSuperTypeOf($type)->yes()) {
                return $traverse($type);
            }

            $modelType = $type->getTemplateType(EloquentCollection::class, 'TModel');
            $models    = $modelType->getObjectClassNames();

            if (count($models) === 0) {
                return $type;
            }

            if (! $this->pivotTypesInCollections) {
                $modelType = $this->removeObjectShapes($modelType);
            }

            return TypeCombinator::union(...array_map(
                fn (string $model): Type => $this->determineCollectionClass($model, TypeCombinator::intersect($modelType, new ObjectType($model))),
                $models,
            ));
        });
    }

    /**
     * Removes class-less object types, such as the pivot shape of BelongsToMany results, while keeping the model type
     * itself, including its template types.
     */
    private function removeObjectShapes(Type $type): Type
    {
        return TypeTraverser::map($type, static function (Type $type, callable $traverse): Type {
            if ($type instanceof UnionType || $type instanceof IntersectionType) {
                return $traverse($type);
            }

            if ($type->isObject()->yes() && $type->getObjectClassNames() === []) {
                return new MixedType();
            }

            return $type;
        });
    }

    private function getTypeFromEloquentCollection(ClassReflection $classReflection): GenericObjectType|null
    {
        $keyType = new BenevolentUnionType([new IntegerType(), new StringType()]);

        $innerValueType = $classReflection->getActiveTemplateTypeMap()->getType('TModel');

        if ($classReflection->is(EloquentCollection::class)) {
            $keyType = new IntegerType();
        }

        if ($innerValueType !== null) {
            return new GenericObjectType(Collection::class, [$keyType, $innerValueType]);
        }

        return null;
    }

    private function getTypeFromIterator(ClassReflection $classReflection): GenericObjectType
    {
        $keyType = new BenevolentUnionType([new IntegerType(), new StringType()]);

        $templateTypes = array_values($classReflection->getActiveTemplateTypeMap()->getTypes());

        if (count($templateTypes) === 1) {
            return new GenericObjectType(Collection::class, [$keyType, $templateTypes[0]]);
        }

        return new GenericObjectType(Collection::class, $templateTypes);
    }
}
