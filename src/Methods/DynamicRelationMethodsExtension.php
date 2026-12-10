<?php

declare(strict_types=1);

namespace Larastan\Larastan\Methods;

use Larastan\Larastan\Reflection\DynamicMethodReflection;
use Larastan\Larastan\Support\DynamicRelationHelper;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\DependencyInjection\Conditional;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\FunctionVariant;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\MethodsClassReflectionExtension;
use PHPStan\Type\Generic\TemplateTypeMap;

/**
 * Relation methods registered with Model::resolveRelationUsing(). The model's
 * __call() runs the resolver with the model and returns what it returns.
 *
 * @internal
 */
#[Conditional(attribute: new AutowiredService(), if: '%resolveDynamicRelations%')]
final class DynamicRelationMethodsExtension implements MethodsClassReflectionExtension
{
    public function __construct(private DynamicRelationHelper $dynamicRelationHelper)
    {
    }

    public function hasMethod(ClassReflection $classReflection, string $methodName): bool
    {
        return $this->dynamicRelationHelper->hasRelation($classReflection, $methodName);
    }

    public function getMethod(ClassReflection $classReflection, string $methodName): MethodReflection
    {
        return new DynamicMethodReflection($classReflection, $methodName, [
            new FunctionVariant(
                TemplateTypeMap::createEmpty(),
                null,
                [],
                false,
                $this->dynamicRelationHelper->getReturnType($classReflection, $methodName),
            ),
        ]);
    }
}
