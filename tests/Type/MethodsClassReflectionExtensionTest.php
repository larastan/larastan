<?php

declare(strict_types=1);

namespace Tests\Type;

use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestConfig;

use function Orchestra\Testbench\laravel_version_compare;
use function version_compare;

use const PHP_VERSION;

final class MethodsClassReflectionExtensionTest extends TypeInferenceTestCase
{
    /** @return iterable<mixed> */
    public static function dataFileAsserts(): iterable
    {
        yield from self::gatherAssertTypes(__DIR__ . '/data/macros.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/dynamic-with-methods.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/fluent-methods.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/manager-methods.php');

        if (laravel_version_compare('13.44.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/manager-methods-l13-44.php');
        }

        yield from self::gatherAssertTypes(__DIR__ . '/data/optional-methods.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/query-builder-methods.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/test-component.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/macroable-forwards-calls.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/macros-probe.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-2657.php');

        if (laravel_version_compare('12.29.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/macros-route-registrar.php');
        }

        if (! version_compare(PHP_VERSION, '8.1.0', '>=')) {
            return;
        }

        yield from self::gatherAssertTypes(__DIR__ . '/data/macros-php-81.php');
    }

    #[DataProvider('dataFileAsserts')]
    public function testFileAsserts(
        string $assertType,
        string $file,
        mixed ...$args,
    ): void {
        $this->assertFileAsserts($assertType, $file, ...$args);
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [TestConfig::DEFAULT];
    }
}
