<?php

declare(strict_types=1);

namespace Larastan\Larastan\Methods;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Larastan\Larastan\Reflection\AnnotationScopeMethodParameterReflection;
use Larastan\Larastan\Reflection\EloquentBuilderMethodReflection;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\MethodsClassReflectionExtension;
use PHPStan\Reflection\MissingMethodFromReflectionException;
use PHPStan\Reflection\ParameterReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\ShouldNotHappenException;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Generic\TemplateObjectType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StaticType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeTraverser;

use function array_key_exists;
use function array_map;
use function array_merge;
use function array_values;
use function assert;
use function in_array;

#[AutowiredService]
final class EloquentBuilderForwardsCallsExtension implements MethodsClassReflectionExtension
{
    /** @var array<string, MethodReflection|null> */
    private array $cache = [];

    public function __construct(private readonly BuilderHelper $builderHelper, private readonly ReflectionProvider $reflectionProvider)
    {
    }

    /**
     * @throws ShouldNotHappenException
     * @throws MissingMethodFromReflectionException
     */
    public function hasMethod(ClassReflection $classReflection, string $methodName): bool
    {
        $cacheKey = $classReflection->getCacheKey() . '-' . $methodName;

        if (array_key_exists($cacheKey, $this->cache)) {
            return $this->cache[$cacheKey] !== null;
        }

        return ($this->cache[$cacheKey] = $this->findMethod($classReflection, $methodName)) !== null;
    }

    public function getMethod(ClassReflection $classReflection, string $methodName): MethodReflection
    {
        $method = $this->cache[$classReflection->getCacheKey() . '-' . $methodName];

        assert($method !== null);

        return $method;
    }

    /**
     * @throws MissingMethodFromReflectionException
     * @throws ShouldNotHappenException
     */
    private function findMethod(ClassReflection $classReflection, string $methodName): MethodReflection|null
    {
        if (! $classReflection->is(EloquentBuilder::class)) {
            return null;
        }

        $loopReflection = $classReflection;

        do {
            $modelType = $loopReflection->getActiveTemplateTypeMap()->getType('TModel');

            if ($modelType !== null) {
                break;
            }

            $loopReflection = $loopReflection->getParentClass();
        } while ($loopReflection !== null);

        if ($modelType === null) {
            return null;
        }

        if ($modelType instanceof TemplateObjectType) {
            $modelType = $modelType->getBound();
        }

        $ref = $this->builderHelper->searchOnEloquentBuilder($classReflection, $methodName, $modelType);

        // Built from the builder's own templates: PHPStan resolves them against the receiver,
        // whereas a resolved `static` or `$this` model type would be rebound to the builder itself.
        if ($classReflection->isGeneric()) {
            $returnType = new GenericObjectType($classReflection->getName(), array_values($classReflection->getTemplateTypeMap()->getTypes()));
        } else {
            $returnType = new ObjectType($classReflection->getName());
        }

        $returnModelType = $returnType->getTemplateType(EloquentBuilder::class, 'TModel');

        if ($ref === null) {
            // Special case for `SoftDeletes` trait
            if (
                in_array($methodName, ['withTrashed', 'onlyTrashed', 'withoutTrashed', 'restore', 'createOrRestore', 'restoreOrCreate'], true) &&
                array_key_exists(SoftDeletes::class, array_merge(...array_map(static fn ($r) => $r->getTraits(true), $modelType->getObjectClassReflections())))
            ) {
                $ref = $this->reflectionProvider->getClass(SoftDeletes::class)->getMethod($methodName, new OutOfClassScope());

                if ($methodName === 'restore') {
                    return new EloquentBuilderMethodReflection(
                        $methodName,
                        $classReflection,
                        $ref->getVariants()[0]->getParameters(),
                        new IntegerType(),
                        $ref->getVariants()[0]->isVariadic(),
                    );
                }

                if ($methodName === 'restoreOrCreate' || $methodName === 'createOrRestore') {
                    return new EloquentBuilderMethodReflection(
                        $methodName,
                        $classReflection,
                        $ref->getVariants()[0]->getParameters(),
                        $returnModelType,
                        $ref->getVariants()[0]->isVariadic(),
                    );
                }

                return new EloquentBuilderMethodReflection(
                    $methodName,
                    $classReflection,
                    $ref->getVariants()[0]->getParameters(),
                    $returnType,
                    $ref->getVariants()[0]->isVariadic(),
                );
            }

            return null;
        }

        // Macros have their own reflection. And return type, parameters, etc. are already set with the closure.
        if ($ref instanceof Macro) {
            return $ref;
        }

        $parametersAcceptor = $ref->getVariants()[0];

        $queryBuilderReflection = $this->builderHelper->resolveQueryBuilderReflection($classReflection);

        if (
            $queryBuilderReflection->is($ref->getDeclaringClass()->getName())
            && $queryBuilderReflection->hasNativeMethod($methodName)
        ) {
            if (! in_array($methodName, $this->builderHelper->getPassthru(), true)) {
                return new EloquentBuilderMethodReflection(
                    $methodName,
                    $classReflection,
                    $parametersAcceptor->getParameters(),
                    $returnType,
                    $parametersAcceptor->isVariadic(),
                    true,
                );
            }

            $returnType = $parametersAcceptor->getReturnType();
        }

        $parameters = $parametersAcceptor->getParameters();

        if ($ref->getDeclaringClass()->is(Model::class)) {
            $parameters = $this->bindStaticParametersToModel($parameters, $returnModelType);
        }

        // Returning custom reflection
        // to ensure return type is always `EloquentBuilder<Model>`
        return new EloquentBuilderMethodReflection(
            $methodName,
            $classReflection,
            $parameters,
            $returnType,
            $parametersAcceptor->isVariadic(),
        );
    }

    /**
     * In a scope, `static` and `$this` refer to the model. Left as is, PHPStan would resolve them
     * against the receiver, which is the builder itself.
     *
     * @param list<ParameterReflection> $parameters
     *
     * @return list<ParameterReflection>
     */
    private function bindStaticParametersToModel(array $parameters, Type $modelType): array
    {
        return array_map(static fn (ParameterReflection $parameter): ParameterReflection => new AnnotationScopeMethodParameterReflection(
            $parameter->getName(),
            TypeTraverser::map(
                $parameter->getType(),
                static fn (Type $type, callable $traverse): Type => $type instanceof StaticType ? $modelType : $traverse($type),
            ),
            $parameter->passedByReference(),
            $parameter->isOptional(),
            $parameter->isVariadic(),
            $parameter->getDefaultValue(),
        ), $parameters);
    }
}
