<?php

declare(strict_types=1);

namespace Larastan\Larastan\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Larastan\Larastan\Methods\MacroClosureBodyResolver;
use PHPStan\Analyser\DeclarationDependencyTracker;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ClosureTypeFactory;
use PHPStan\Type\Type;
use ReflectionFunction;
use ReflectionProperty;

use function array_key_exists;
use function is_array;

/**
 * Relations registered with Model::resolveRelationUsing() while the application
 * boots. A model's __call() and its attribute access look them up by name.
 *
 * @internal
 */
#[AutowiredService]
final class DynamicRelationHelper
{
    /** @var array<string, array<string, Closure>> */
    private array $resolvers = [];

    /** @var array<array-key, mixed>|null */
    private array|null $registeredResolvers = null;

    public function __construct(
        private MacroClosureBodyResolver $closureBodyResolver,
        private ClosureTypeFactory $closureTypeFactory,
        private DeclarationDependencyTracker $declarationDependencyTracker,
        #[AutowiredParameter]
        private bool $resolveDynamicRelations = false,
    ) {
    }

    public function hasRelation(ClassReflection $classReflection, string $relationName): bool
    {
        return array_key_exists($relationName, $this->getResolvers($classReflection));
    }

    /** What the relation method returns, inferred from the body of the resolver. */
    public function getReturnType(ClassReflection $classReflection, string $relationName): Type
    {
        $resolver = $this->getResolvers($classReflection)[$relationName];

        // The resolver receives the model, so its body is inferred in the scope of the model.
        $closureType = $this->closureBodyResolver->resolve($resolver, $classReflection, $relationName)
            ?? $this->closureTypeFactory->fromClosureObject($resolver);

        return $closureType->getReturnType();
    }

    /**
     * The resolvers registered for the class and its parents, the class's own
     * taking precedence, as Model::relationResolver() looks them up.
     *
     * What the class declares then depends on the files defining them: each
     * file depending on the class is analysed again when one of them changes.
     *
     * @return array<string, Closure>
     */
    private function getResolvers(ClassReflection $classReflection): array
    {
        $className = $classReflection->getName();

        if (array_key_exists($className, $this->resolvers)) {
            return $this->resolvers[$className];
        }

        if (! $this->resolveDynamicRelations || ! $classReflection->is(Model::class)) {
            return $this->resolvers[$className] = [];
        }

        $this->registeredResolvers ??= (new ReflectionProperty(Model::class, 'relationResolvers'))->getValue();

        $resolvers = [];

        foreach ([$className, ...$classReflection->getParentClassesNames()] as $name) {
            $registered = $this->registeredResolvers[$name] ?? [];

            if (! is_array($registered)) {
                continue;
            }

            foreach ($registered as $relationName => $resolver) {
                if (! $resolver instanceof Closure || array_key_exists($relationName, $resolvers)) {
                    continue;
                }

                $resolvers[(string) $relationName] = $resolver;

                $file = (new ReflectionFunction($resolver))->getFileName();

                if ($file === false) {
                    continue;
                }

                $this->declarationDependencyTracker->trackFileDependency($classReflection, $file);
            }
        }

        return $this->resolvers[$className] = $resolvers;
    }
}
