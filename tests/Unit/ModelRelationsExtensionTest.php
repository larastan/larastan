<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Account;
use Larastan\Larastan\Properties\MigrationHelper;
use Larastan\Larastan\Properties\SchemaTableResultCacheValueExtension;
use Larastan\Larastan\Properties\SquashedMigrationHelper;
use PHPStan\Analyser\FileAnalyser;
use PHPStan\Analyser\ResultCache\ClassResultCacheValueExtension;
use PHPStan\Analyser\ValueDependencyCollector;
use PHPStan\Collectors\Registry as CollectorRegistry;
use PHPStan\File\FileHelper;
use PHPStan\Rules\DirectRegistry as DirectRuleRegistry;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\Test;

class ModelRelationsExtensionTest extends PHPStanTestCase
{
    #[Test]
    public function it_tracks_the_related_model_of_an_aggregate_and_its_table(): void
    {
        $container = self::getContainer();
        $file      = $container->getByType(FileHelper::class)->normalizePath(__DIR__ . '/data/relation-aggregate-dependency.php');
        $result    = $container->getByType(FileAnalyser::class)->analyseFile(
            $file,
            [$file => true],
            new DirectRuleRegistry([]),
            new CollectorRegistry([]),
            null,
        );

        $dependencies = $result->getValueDependencies()['dependents'][$file]['analysis'] ?? [];

        self::assertContains(
            ValueDependencyCollector::getId(ClassResultCacheValueExtension::class, ClassResultCacheValueExtension::createKey(Account::class)),
            $dependencies,
        );

        $accountsKey = SchemaTableResultCacheValueExtension::createKey(
            'accounts',
            $container->getByType(MigrationHelper::class)->getMigrationPaths(),
            $container->getByType(SquashedMigrationHelper::class)->getSchemaPaths(),
        );

        self::assertContains(ValueDependencyCollector::getId(SchemaTableResultCacheValueExtension::class, $accountsKey), $dependencies);
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../phpstan-tests.neon'];
    }
}
