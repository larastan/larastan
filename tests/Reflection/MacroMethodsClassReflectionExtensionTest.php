<?php

declare(strict_types=1);

namespace Reflection;

use App\MacroableWithOwnCallStatic;
use Generator;
use Illuminate\Contracts\Routing\ResponseFactory as ResponseFactoryContract;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Larastan\Larastan\Methods\MacroMethodsClassReflectionExtension;
use Larastan\Larastan\Support\MacroHelper;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\ObjectType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestConfig;

final class MacroMethodsClassReflectionExtensionTest extends PHPStanTestCase
{
    private ReflectionProvider $reflectionProvider;

    private MacroMethodsClassReflectionExtension $reflectionExtension;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reflectionProvider  = $this->createReflectionProvider();
        $this->reflectionExtension = new MacroMethodsClassReflectionExtension(self::getContainer()->getByType(MacroHelper::class), $this->reflectionProvider);
    }

    #[Test]
    #[DataProvider('methodAndClassProvider')]
    public function it_can_find_macros_on_a_class(string $class, string $methodName): void
    {
        $requestClass = $this->reflectionProvider->getClass($class);

        $this->assertTrue($this->reflectionExtension->hasMethod($requestClass, $methodName));
    }

    #[Test]
    #[DataProvider('methodAndThrowTypeProvider')]
    public function it_can_set_throw_type_for_macros(string $class, string $methodName, string $exceptionClass): void
    {
        $requestClass = $this->reflectionProvider->getClass($class);

        $this->assertTrue($this->reflectionExtension->hasMethod($requestClass, $methodName));

        $method = $this->reflectionExtension->getMethod($requestClass, $methodName);

        $this->assertNotNull($method->getThrowType());
        $this->assertInstanceOf(ObjectType::class, $method->getThrowType());
        $this->assertSame($exceptionClass, $method->getThrowType()->getClassName());
    }

    #[Test]
    #[DataProvider('macroStaticnessProvider')]
    public function it_marks_macros_using_this_as_instance_methods(string $class, string $methodName, bool $isStatic): void
    {
        $classReflection = $this->reflectionProvider->getClass($class);

        $this->assertTrue($this->reflectionExtension->hasMethod($classReflection, $methodName));
        $this->assertSame($isStatic, $this->reflectionExtension->getMethod($classReflection, $methodName)->isStatic());
    }

    /** @return Generator<string, array{class-string, string, bool}> */
    public static function macroStaticnessProvider(): Generator
    {
        // Registered in a service provider, where the closure is bound to $this.
        yield 'closure using $this' => [Request::class, 'validate', false];

        // Registered at file scope, where the closure is not bound to anything.
        yield 'unbound closure using $this' => [Collection::class, 'probeThisGeneric', false];
        yield 'unbound arrow function using $this' => [Collection::class, 'probeThisFirst', false];
        yield 'closure without $this' => [Collection::class, 'probeUntyped', true];
        yield 'arrow function without $this' => [Collection::class, 'probeStatic', true];
        yield 'static closure' => [Collection::class, 'probeStaticClosure', true];

        // The facade forwards static calls to an instance; the class itself does not.
        yield 'facade macro using $this' => [Route::class, 'facadeMacro', true];
        yield 'class macro using $this' => [Router::class, 'facadeMacro', false];

        // Contracts are only called on an instance.
        yield 'contract macro using $this' => [ResponseFactoryContract::class, 'probeThisResponse', false];

        // A custom __callStatic decides for itself how macros are called.
        yield 'macro using $this behind a custom __callStatic' => [MacroableWithOwnCallStatic::class, 'probeOwnCallStatic', true];
    }

    /** @return Generator<int, array{class-string, string}> */
    public static function methodAndClassProvider(): Generator
    {
        yield [Request::class, 'validate'];
        yield [Request::class, 'validateWithBag'];
        yield [Request::class, 'hasValidSignature'];
        yield [Request::class, 'hasValidRelativeSignature'];
    }

    /** @return Generator<int, array{class-string, string, class-string}> */
    public static function methodAndThrowTypeProvider(): Generator
    {
        yield [Request::class, 'validate', ValidationException::class];
        yield [Request::class, 'validateWithBag', ValidationException::class];
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [TestConfig::EXTENSION];
    }
}
