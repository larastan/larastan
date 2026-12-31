<?php

declare(strict_types=1);

namespace Larastan\Larastan\ReturnTypes;

use Illuminate\Validation\Rules\Numeric;
use Larastan\Larastan\Support\Validation\RuleTypes;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\DependencyInjection\Conditional;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function array_map;

/** Narrows the value a fluent numeric rule accepts as constraints are added to it. */
#[Conditional(attribute: new AutowiredService(), if: '%checkFormRequestTypes%')]
final class NumericRuleExtension implements DynamicMethodReturnTypeExtension
{
    /** The constraint each argument adds, in parameter order. */
    private const BOUNDS = ['min' => ['Min'], 'max' => ['Max'], 'between' => ['Min', 'Max'], 'exactly' => ['Size']];

    public function getClass(): string
    {
        return Numeric::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getDeclaringClass()->getName() === Numeric::class
            && (new ObjectType(Numeric::class))->isSuperTypeOf($methodReflection->getVariants()[0]->getReturnType())->yes();
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type
    {
        $name      = $methodReflection->getName();
        $value     = $scope->getType($methodCall->var)->getTemplateType(Numeric::class, 'TValue');
        $arguments = $methodCall->getArgs();

        if ($name === 'integer' && isset($arguments[0]) && ! $arguments[0]->unpack && $scope->getType($arguments[0]->value)->isTrue()->yes()) {
            $value = new IntegerType();
        }

        foreach (self::BOUNDS[$name] ?? [] as $index => $bound) {
            if (! isset($arguments[$index]) || $arguments[$index]->unpack) {
                break;
            }

            $argument = $scope->getType($arguments[$index]->value);
            $values   = $argument->getConstantScalarValues();

            if ($values === [] || ! $argument->isConstantScalarValue()->yes()) {
                continue;
            }

            $value = TypeCombinator::union(...array_map(
                static fn ($limit): Type => RuleTypes::bound($value, [$bound => [[(string) $limit]]]),
                $values,
            ));
        }

        return new GenericObjectType(Numeric::class, [$value]);
    }
}
