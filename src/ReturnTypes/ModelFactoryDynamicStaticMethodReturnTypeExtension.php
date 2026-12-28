<?php

declare(strict_types=1);

namespace Larastan\Larastan\ReturnTypes;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Larastan\Larastan\Types\Factory\ModelFactoryType;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\TrinaryLogic;
use PHPStan\Type\Accessory\AccessoryNumericStringType;
use PHPStan\Type\DynamicStaticMethodReturnTypeExtension;
use PHPStan\Type\ErrorType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function array_map;
use function class_exists;
use function count;

#[AutowiredService]
final class ModelFactoryDynamicStaticMethodReturnTypeExtension implements DynamicStaticMethodReturnTypeExtension
{
    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
    ) {
    }

    public function getClass(): string
    {
        return Model::class;
    }

    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'factory';
    }

    public function getTypeFromStaticMethodCall(
        MethodReflection $methodReflection,
        StaticCall $methodCall,
        Scope $scope,
    ): Type {
        $class = $methodCall->class;

        $calledOnType = $class instanceof Name
           ? new ObjectType($scope->resolveName($class))
           : $scope->getType($class);

        if (count($methodCall->getArgs()) === 0) {
            $isSingleModel = TrinaryLogic::createYes();
        } else {
            $argType = $scope->getType($methodCall->getArgs()[0]->value);

            $numericType = TypeCombinator::union(
                new IntegerType(),
                new FloatType(),
                TypeCombinator::intersect(
                    new StringType(),
                    new AccessoryNumericStringType(),
                ),
            );

            $isSingleModel = $numericType->isSuperTypeOf($argType)->negate()->result;
        }

        return TypeCombinator::union(...array_map(
            function (ClassReflection $classReflection) use ($scope, $isSingleModel): ErrorType|ModelFactoryType {
                $factoryReflection = $this->getFactoryReflection($classReflection, $scope);

                if ($factoryReflection === null) {
                    return new ErrorType();
                }

                return new ModelFactoryType($factoryReflection->getName(), null, $factoryReflection, $isSingleModel);
            },
            $calledOnType->getObjectClassReflections(),
        ));
    }

    private function getFactoryReflection(
        ClassReflection $modelReflection,
        Scope $scope,
    ): ClassReflection|null {
        // An override of newFactory() is the most specific declaration. When the model does not
        // override it, factory() returns the HasFactory TFactory generic.
        $factoryReflection = $this->getFactoryFromMethodReturnType($modelReflection, 'newFactory', $scope);

        if ($factoryReflection !== null) {
            return $factoryReflection;
        }

        // TFactory is bound on the class that uses HasFactory. A subclass that inherits the trait
        // gets the factory of its own conventional name, unless it inherits the $factory property
        // or a factory() override.
        if (! $this->isFactoryGenericBoundTo($modelReflection)) {
            return $this->getFactoryFromNamingConvention($modelReflection)
                ?? $this->getFactoryFromMethodReturnType($modelReflection, 'factory', $scope);
        }

        return $this->getFactoryFromMethodReturnType($modelReflection, 'factory', $scope)
            ?? $this->getFactoryFromNamingConvention($modelReflection);
    }

    private function isFactoryGenericBoundTo(ClassReflection $modelReflection): bool
    {
        if (! $modelReflection->hasNativeMethod('factory')) {
            return false;
        }

        $factoryMethod = $modelReflection->getNativeReflection()->getMethod('factory');

        return $factoryMethod->getDeclaringClass()->getName() === $modelReflection->getName()
            || $factoryMethod->getFileName() !== $this->reflectionProvider->getClass(HasFactory::class)->getFileName()
            || ($modelReflection->hasNativeProperty('factory') && $modelReflection->getNativeProperty('factory')->isStatic());
    }

    private function getFactoryFromNamingConvention(ClassReflection $modelReflection): ClassReflection|null
    {
        /** @phpstan-ignore argument.type (guaranteed to be model class-string) */
        $factoryClass = Factory::resolveFactoryName($modelReflection->getName());

        if (class_exists($factoryClass)) {
            return $this->reflectionProvider->getClass($factoryClass);
        }

        return null;
    }

    private function getFactoryFromMethodReturnType(
        ClassReflection $modelReflection,
        string $methodName,
        Scope $scope,
    ): ClassReflection|null {
        if (! $modelReflection->hasMethod($methodName)) {
            return null;
        }

        $factoryReflections = $modelReflection->getMethod($methodName, $scope)
            ->getVariants()[0]
            ->getReturnType()
            ->getObjectClassReflections();

        if (count($factoryReflections) !== 1) {
            return null;
        }

        foreach ($factoryReflections as $factoryReflection) {
            if (
                $factoryReflection->is(Factory::class)
                && ! $factoryReflection->isAbstract()
            ) {
                return $factoryReflection;
            }
        }

        return null;
    }
}
