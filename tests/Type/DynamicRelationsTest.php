<?php

declare(strict_types=1);

namespace Tests\Type;

use Generator;
use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class DynamicRelationsTest extends TypeInferenceTestCase
{
    public static function dataFileAsserts(): Generator
    {
        yield from self::gatherAssertTypes(__DIR__ . '/data/dynamic-relations.php');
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
        return [
            __DIR__ . '/../phpstan-tests.neon',
            __DIR__ . '/data/config-dynamic-relations.neon',
        ];
    }
}
