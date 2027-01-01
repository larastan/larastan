<?php

declare(strict_types=1);

namespace Tests\Type;

use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestConfig;

final class CollectionDynamicReturnTypeExtensionTest extends TypeInferenceTestCase
{
    /** @return iterable<mixed> */
    public static function dataFileAsserts(): iterable
    {
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-filter.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-multi-group-by.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-reject.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-where.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-where-not-null.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-nullsafe-chain.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-values-list.php');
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
        return [TestConfig::EXTENSION];
    }
}
