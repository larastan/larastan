<?php

declare(strict_types=1);

namespace Reflection;

use Generator;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Session\Session;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Storage;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestConfig;

final class ForwardedMethodsStaticnessTest extends PHPStanTestCase
{
    #[Test]
    #[DataProvider('forwardedMethodProvider')]
    public function it_keeps_the_staticness_of_forwarded_methods(string $class, string $methodName, bool $isStatic): void
    {
        $classReflection = $this->createReflectionProvider()->getClass($class);

        $this->assertTrue($classReflection->hasMethod($methodName));
        $this->assertSame($isStatic, $classReflection->getMethod($methodName, new OutOfClassScope())->isStatic());
    }

    /** @return Generator<string, array{class-string, string, bool}> */
    public static function forwardedMethodProvider(): Generator
    {
        // Contracts are implemented by an instance; the concrete method decides.
        yield 'contract to instance method' => [Application::class, 'getCachedConfigPath', false];
        yield 'contract to static method' => [Application::class, 'inferBasePath', true];
        yield 'session contract to instance method' => [Session::class, 'ageFlashData', false];

        // Managers forward instance calls to their driver.
        yield 'manager to driver method' => [SessionManager::class, 'has', false];
        yield 'manager to another driver method' => [SessionManager::class, 'now', false];

        // Auth contracts forward to the auth models, the auth manager to the guard.
        yield 'auth contract to model method' => [Authenticatable::class, 'getAllCapsName', false];
        yield 'auth manager to guard method' => [AuthManager::class, 'check', false];

        // Facades are called statically.
        yield 'facade to root method' => [Storage::class, 'disk', true];
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [TestConfig::EXTENSION];
    }
}
