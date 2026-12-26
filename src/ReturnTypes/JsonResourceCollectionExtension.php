<?php

declare(strict_types=1);

namespace Larastan\Larastan\ReturnTypes;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\DynamicStaticMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Generic\TemplateType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\UnionType;

use function count;
use function in_array;

/** @internal */
#[AutowiredService]
final class JsonResourceCollectionExtension implements DynamicStaticMethodReturnTypeExtension
{
    public function getClass(): string
    {
        return JsonResource::class;
    }

    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getDeclaringClass()->getName() === JsonResource::class
            && in_array($methodReflection->getName(), ['collection', 'newCollection'], true);
    }

    public function getTypeFromStaticMethodCall(
        MethodReflection $methodReflection,
        StaticCall $methodCall,
        Scope $scope,
    ): Type|null {
        $isParentCall = false;

        if ($methodCall->class instanceof Name) {
            $className = $methodCall->class->toLowerString();

            if (in_array($className, ['parent', 'self', 'static'], true) && $scope->isInClass()) {
                $isParentCall = $className === 'parent';
                $calledOnType = $scope->resolveTypeByName(new Name('static'));
            } else {
                $calledOnType = $scope->resolveTypeByName($methodCall->class);
            }
        } else {
            $calledOnType = $scope->getType($methodCall->class)->getObjectTypeOrClassStringObjectType();
        }

        return $this->resolveCalledType(
            $calledOnType,
            $methodReflection->getName(),
            $isParentCall,
            $methodCall,
            $scope,
        );
    }

    private function resolveCalledType(
        Type $calledType,
        string $methodName,
        bool $isParentCall,
        StaticCall $methodCall,
        Scope $scope,
    ): Type|null {
        if ($calledType instanceof UnionType && ! $calledType instanceof TemplateType) {
            return $this->resolveUnion($calledType, $methodName, $isParentCall, $methodCall, $scope);
        }

        $classReflections = $calledType->getObjectClassReflections();

        if ($classReflections === []) {
            return null;
        }

        $allUseDefault = true;

        foreach ($classReflections as $classReflection) {
            if (! $classReflection->is(JsonResource::class)) {
                return null;
            }

            if ($this->usesDefaultCollection($classReflection, $methodName, $isParentCall)) {
                continue;
            }

            $allUseDefault = false;
        }

        if ($allUseDefault) {
            return new GenericObjectType(AnonymousResourceCollection::class, [$calledType]);
        }

        if ($calledType instanceof UnionType) {
            return $this->resolveUnion($calledType, $methodName, $isParentCall, $methodCall, $scope);
        }

        if (count($classReflections) !== 1) {
            return null;
        }

        $classReflection = $classReflections[0];

        if ($methodName === 'newCollection') {
            $newCollectionMethod = $classReflection->getMethod('newCollection', $scope);

            return ParametersAcceptorSelector::selectFromArgs(
                $scope,
                $methodCall->getArgs(),
                $newCollectionMethod->getVariants(),
            )->getReturnType();
        }

        if (
            ! $isParentCall
            && $classReflection->hasNativeMethod('collection')
            && $classReflection->getNativeMethod('collection')->getDeclaringClass()->getName() !== JsonResource::class
        ) {
            $collectionMethod = $classReflection->getMethod('collection', $scope);

            return ParametersAcceptorSelector::selectFromArgs(
                $scope,
                $methodCall->getArgs(),
                $collectionMethod->getVariants(),
            )->getReturnType();
        }

        if (! $classReflection->hasMethod('newCollection')) {
            return null;
        }

        $newCollectionMethod = $classReflection->getMethod('newCollection', $scope);

        return ParametersAcceptorSelector::selectFromArgs(
            $scope,
            $methodCall->getArgs(),
            $newCollectionMethod->getVariants(),
        )->getReturnType();
    }

    private function resolveUnion(
        UnionType $unionType,
        string $methodName,
        bool $isParentCall,
        StaticCall $methodCall,
        Scope $scope,
    ): Type|null {
        $returnTypes = [];

        foreach ($unionType->getTypes() as $memberType) {
            $resolved = $this->resolveCalledType(
                $memberType,
                $methodName,
                $isParentCall,
                $methodCall,
                $scope,
            );

            if ($resolved === null) {
                return null;
            }

            $returnTypes[] = $resolved;
        }

        return TypeCombinator::union(...$returnTypes);
    }

    private function usesDefaultCollection(
        ClassReflection $classReflection,
        string $methodName,
        bool $isParentCall,
    ): bool {
        if ($methodName === 'newCollection') {
            return $isParentCall
                || (
                    $classReflection->hasNativeMethod('newCollection')
                    && $classReflection->getNativeMethod('newCollection')->getDeclaringClass()->getName() === JsonResource::class
                );
        }

        if (
            ! $isParentCall
            && $classReflection->hasNativeMethod('collection')
            && $classReflection->getNativeMethod('collection')->getDeclaringClass()->getName() !== JsonResource::class
        ) {
            return false;
        }

        return $classReflection->hasNativeMethod('newCollection')
            && $classReflection->getNativeMethod('newCollection')->getDeclaringClass()->getName() === JsonResource::class;
    }
}
