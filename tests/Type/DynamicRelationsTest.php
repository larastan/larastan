<?php

declare(strict_types=1);

namespace Tests\Type;

use Generator;
use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestConfig;

final class DynamicRelationsTest extends TypeInferenceTestCase
{
    use GathersRelationAsserts;

    /** @return Generator<mixed> */
    public static function dataFileAsserts(): Generator
    {
        yield from self::gatherRelationAsserts(__DIR__ . '/data/dynamic-relations.php');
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
        return [TestConfig::DEFAULT, TestConfig::DYNAMIC_RELATIONS];
    }
}
