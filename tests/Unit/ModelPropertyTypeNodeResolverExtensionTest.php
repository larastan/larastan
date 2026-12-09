<?php

declare(strict_types=1);

namespace Tests\Unit;

use Larastan\Larastan\Properties\MigrationHelper;
use Larastan\Larastan\Properties\SchemaTableResultCacheValueExtension;
use Larastan\Larastan\Properties\SquashedMigrationHelper;
use PHPStan\Analyser\FileAnalyser;
use PHPStan\Analyser\ValueDependencyCollector;
use PHPStan\Collectors\Registry as CollectorRegistry;
use PHPStan\File\FileHelper;
use PHPStan\Rules\DirectRegistry as DirectRuleRegistry;
use PHPStan\Rules\FunctionCallParametersCheck;
use PHPStan\Rules\Methods\CallMethodsRule;
use PHPStan\Rules\Methods\MethodCallCheck;
use PHPStan\Rules\NonStringableDynamicAccessCheck;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\Test;

class ModelPropertyTypeNodeResolverExtensionTest extends PHPStanTestCase
{
    #[Test]
    public function it_tracks_the_table_of_the_model_for_callers_of_a_method_with_a_model_property_parameter(): void
    {
        $container = self::getContainer();
        $file      = $container->getByType(FileHelper::class)->normalizePath(__DIR__ . '/data/model-property-schema-dependency.php');

        $result = $container->getByType(FileAnalyser::class)->analyseFile(
            $file,
            [$file => true],
            // The columns are tracked when the argument is checked against the parameter
            new DirectRuleRegistry([
                new CallMethodsRule(
                    $container->getByType(MethodCallCheck::class),
                    $container->getByType(FunctionCallParametersCheck::class),
                    $container->getByType(NonStringableDynamicAccessCheck::class),
                ),
            ]),
            new CollectorRegistry([]),
            null,
        );

        self::assertSame([], $result->getErrors());

        $usersKey = SchemaTableResultCacheValueExtension::createKey(
            'users',
            $container->getByType(MigrationHelper::class)->getMigrationPaths(),
            $container->getByType(SquashedMigrationHelper::class)->getSchemaPaths(),
        );

        self::assertContains(
            ValueDependencyCollector::getId(SchemaTableResultCacheValueExtension::class, $usersKey),
            $result->getValueDependencies()['dependents'][$file]['analysis'],
        );
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../Type/data/config-check-model-properties.neon'];
    }
}
