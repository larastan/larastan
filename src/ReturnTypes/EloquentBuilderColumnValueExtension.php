<?php

declare(strict_types=1);

namespace Larastan\Larastan\ReturnTypes;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\BenevolentUnionType;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function in_array;
use function preg_match;

/**
 * Types the values of pluck(), value(), valueOrFail() and soleValue() with the
 * readable type of the model property named by the column. Eloquent reads them
 * through the model, so casts and accessors apply.
 */
#[AutowiredService]
final class EloquentBuilderColumnValueExtension implements DynamicMethodReturnTypeExtension
{
    private const METHODS = ['pluck', 'value', 'valueOrFail', 'soleValue'];

    public function getClass(): string
    {
        return EloquentBuilder::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $this->isSupported($methodReflection);
    }

    /** A custom builder that overrides the method keeps the return type it declares. */
    public function isSupported(MethodReflection $methodReflection): bool
    {
        $name = $methodReflection->getName();

        if (! in_array($name, self::METHODS, true)) {
            return false;
        }

        // Static model calls report the custom builder even when it inherits the method.
        $class = $methodReflection->getDeclaringClass();

        return $class->is(EloquentBuilder::class)
            && $class->hasNativeMethod($name)
            && $class->getNativeMethod($name)->getDeclaringClass()->getName() === EloquentBuilder::class;
    }

    public function getTypeFromMethodCall(
        MethodReflection $methodReflection,
        MethodCall $methodCall,
        Scope $scope,
    ): Type|null {
        return $this->getTypeForModel(
            $methodReflection,
            $scope->getType($methodCall->var)->getTemplateType(EloquentBuilder::class, 'TModel'),
            $methodCall->getArgs(),
            $scope,
        );
    }

    /**
     * Also used for the calls that models and relations forward to their builder.
     *
     * @param array<Arg> $args
     */
    public function getTypeForModel(MethodReflection $methodReflection, Type $modelType, array $args, Scope $scope): Type|null
    {
        $methodName = $methodReflection->getName();
        $columnArg  = $args[0] ?? null;

        if (! $this->isSupported($methodReflection) || $columnArg === null || $columnArg->unpack) {
            return null;
        }

        if (! (new ObjectType(Model::class))->isSuperTypeOf($modelType)->yes()) {
            return null;
        }

        $valueType = $this->getColumnType($modelType, $scope->getType($columnArg->value), $scope);

        if ($valueType === null) {
            return null;
        }

        return match ($methodName) {
            'pluck' => $this->getPluckType($valueType, isset($args[1]) ? $scope->getType($args[1]->value) : null),
            'value' => TypeCombinator::addNull($valueType),
            default => $valueType,
        };
    }

    /** The keys are the raw values of the key column, without casts or accessors. */
    private function getPluckType(Type $valueType, Type|null $keyColumnType): Type
    {
        $keyType = $keyColumnType === null || $keyColumnType->isNull()->yes()
            ? new IntegerType()
            : new BenevolentUnionType([new IntegerType(), new StringType()]);

        return new GenericObjectType(Collection::class, [$keyType, $valueType]);
    }

    /** The type of the column, or null when it is not a plain column of the model. */
    private function getColumnType(Type $modelType, Type $columnType, Scope $scope): Type|null
    {
        $constantStrings = $columnType->getConstantStrings();

        if ($constantStrings === []) {
            return null;
        }

        $types = [];

        foreach ($constantStrings as $constantString) {
            $column = $constantString->getValue();

            // Qualified columns may come from a joined table and aliases do not name a model property.
            if (preg_match('/^\w+$/', $column) !== 1 || ! $modelType->hasInstanceProperty($column)->yes()) {
                return null;
            }

            $types[] = $modelType->getInstanceProperty($column, $scope)->getReadableType();
        }

        return TypeCombinator::union(...$types);
    }
}
