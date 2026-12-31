<?php

declare(strict_types=1);

namespace Larastan\Larastan\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Larastan\Larastan\Internal\RecursionGuard;
use Larastan\Larastan\Reflection\ReflectionHelper;
use Larastan\Larastan\Support\FormRequestHelper;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\DependencyInjection\Conditional;
use PHPStan\Type\ExpressionTypeResolverExtension;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;

use function count;
use function spl_object_id;

/**
 * Leaves the fields of a form request untyped while it reads them before validation has run.
 *
 * @internal
 */
#[Conditional(attribute: new AutowiredService(), if: '%checkFormRequestTypes%')]
final class FormRequestPropertyTypeExtension implements ExpressionTypeResolverExtension
{
    public function __construct(private FormRequestHelper $helper)
    {
    }

    public function getType(Expr $expr, Scope $scope): Type|null
    {
        if (! $expr instanceof PropertyFetch && ! $expr instanceof ArrayDimFetch) {
            return null;
        }

        $classReflection = $scope->getClassReflection();

        if ($classReflection === null || ! $classReflection->is(FormRequest::class)) {
            return null;
        }

        // PHPStan tracks offsets separately from the property after checks such as isset().
        $property = $expr;

        while ($property instanceof ArrayDimFetch) {
            $property = $property->var;
        }

        if (! $property instanceof PropertyFetch || ! $this->helper->isBeforeValidation($scope->getType($property->var), $scope)) {
            return null;
        }

        if ($property->name instanceof Identifier) {
            $name = $property->name->name;
        } else {
            $names = $scope->getType($property->name)->getConstantStrings();

            if (count($names) !== 1) {
                return null;
            }

            $name = $names[0]->getValue();
        }

        if ($classReflection->hasNativeProperty($name) || ReflectionHelper::hasPropertyTag($classReflection, $name)) {
            return null;
        }

        if (! $scope->hasExpressionType($expr)->yes()) {
            return $expr instanceof PropertyFetch ? new MixedType() : null;
        }

        // Keep narrowing from runtime checks without the validated property type.
        // Resolving the native type re-enters this extension for the same fetch.
        return RecursionGuard::run(self::class . spl_object_id($expr), static fn (): Type => $scope->getNativeType($expr));
    }
}
