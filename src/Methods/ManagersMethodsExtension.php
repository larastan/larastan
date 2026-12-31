<?php

declare(strict_types=1);

namespace Larastan\Larastan\Methods;

use BackedEnum;
use Illuminate\Support\Manager;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Larastan\Larastan\Concerns;
use Larastan\Larastan\Internal\RecursionGuard;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\MethodsClassReflectionExtension;
use PHPStan\Reflection\ReflectionProvider;
use UnitEnum;

use function count;
use function is_string;

/** @internal */
#[AutowiredService]
final class ManagersMethodsExtension implements MethodsClassReflectionExtension
{
    use Concerns\HasContainer;

    /** @var array<string, MethodReflection> */
    private array $cache = [];

    public function __construct(private ReflectionProvider $reflectionProvider)
    {
    }

    public function hasMethod(ClassReflection $classReflection, string $methodName): bool
    {
        if (! $classReflection->is(Manager::class) || $classReflection->isAbstract()) {
            return false;
        }

        $key = $classReflection->getCacheKey() . '-' . $methodName;

        if (isset($this->cache[$key])) {
            return true;
        }

        $concrete = $this->resolve($classReflection->getName());

        if ($concrete === null) {
            return false;
        }

        $driver        = null;
        $declaredTypes = [];

        try {
            $driver        = $concrete->driver();
            $defaultDriver = $concrete->getDefaultDriver();

            if ($defaultDriver instanceof UnitEnum) {
                $defaultDriver = $defaultDriver instanceof BackedEnum ? (string) $defaultDriver->value : $defaultDriver->name;
            }

            $createMethod = is_string($defaultDriver) ? 'create' . Str::studly($defaultDriver) . 'Driver' : null;

            if ($createMethod !== null && $classReflection->hasNativeMethod($createMethod)) {
                $declaredTypes = $classReflection->getNativeMethod($createMethod)->getVariants()[0]->getReturnType()->getObjectClassReflections();
            }
        } catch (InvalidArgumentException) {
        }

        if ($driver === null) {
            return false;
        }

        $driverClass = $driver::class;

        if (! $this->reflectionProvider->hasClass($driverClass)) {
            return false;
        }

        $driverReflection = $this->reflectionProvider->getClass($driverClass);

        if (! $driverReflection->hasMethod($methodName)) {
            return false;
        }

        // A driver registered with extend() does not have to implement the declared interface.
        if (count($declaredTypes) === 1 && $driverReflection->implementsInterface($declaredTypes[0]->getName())) {
            $driverReflection = $declaredTypes[0];

            // The interface can be bound to the manager itself.
            if (RecursionGuard::run($key, static fn (): bool => $driverReflection->hasMethod($methodName)) !== true) {
                return false;
            }
        }

        // Manager::__call() forwards to the driver instance; it has no __callStatic().
        $this->cache[$key] = $driverReflection->getMethod($methodName, new OutOfClassScope());

        return true;
    }

    public function getMethod(ClassReflection $classReflection, string $methodName): MethodReflection
    {
        return $this->cache[$classReflection->getCacheKey() . '-' . $methodName];
    }
}
