<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\ChildUser;
use App\Team;
use App\User;
use Larastan\Larastan\Methods\MacroClosureBodyResolver;
use Larastan\Larastan\Support\DynamicRelationHelper;
use PHPStan\Analyser\DeclarationDependencyTracker;
use PHPStan\Analyser\FileAnalyser;
use PHPStan\Analyser\ResultCache\FileResultCacheValueExtension;
use PHPStan\Analyser\ValueDependencyCollector;
use PHPStan\Collectors\Registry as CollectorRegistry;
use PHPStan\File\FileHelper;
use PHPStan\Rules\DirectRegistry as DirectRuleRegistry;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\ClosureTypeFactory;
use PHPUnit\Framework\Attributes\Test;

use function dirname;

final class DynamicRelationHelperTest extends PHPStanTestCase
{
    #[Test]
    public function it_finds_the_relations_registered_for_a_model_and_its_parents_only_when_enabled(): void
    {
        $reflectionProvider = $this->createReflectionProvider();
        $user               = $reflectionProvider->getClass(User::class);
        $team               = $reflectionProvider->getClass(Team::class);

        $enabled = $this->createHelper(true);

        self::assertTrue($enabled->hasRelation($user, 'dynamicPosts'));
        self::assertTrue($enabled->hasRelation($reflectionProvider->getClass(ChildUser::class), 'dynamicPosts'));
        self::assertFalse($enabled->hasRelation($user, 'dynamicChildOnly'));
        self::assertFalse($enabled->hasRelation($team, 'dynamicPosts'));

        self::assertFalse($this->createHelper(false)->hasRelation($user, 'dynamicPosts'));
    }

    #[Test]
    public function it_tracks_the_files_registering_the_relations_of_a_model(): void
    {
        $collector = self::getContainer()->getByType(ValueDependencyCollector::class);
        $id        = ValueDependencyCollector::getId(
            FileResultCacheValueExtension::class,
            $collector->getFileKey(__DIR__ . '/../bootstrap.php'),
        );

        self::assertContains($id, $this->analyseValueDependencies(__DIR__ . '/data/dynamic-relation-dependency.php'));
        self::assertNotContains($id, $this->analyseValueDependencies(__DIR__ . '/data/no-dynamic-relation-dependency.php'));
    }

    private function createHelper(bool $resolveDynamicRelations): DynamicRelationHelper
    {
        $container = self::getContainer();

        return new DynamicRelationHelper(
            $container->getByType(MacroClosureBodyResolver::class),
            $container->getByType(ClosureTypeFactory::class),
            $container->getByType(DeclarationDependencyTracker::class),
            $resolveDynamicRelations,
        );
    }

    /** @return list<string> the ids of the values the analysis of the file depends on */
    private function analyseValueDependencies(string $file): array
    {
        $file   = self::getContainer()->getByType(FileHelper::class)->normalizePath($file);
        $result = self::getContainer()->getByType(FileAnalyser::class)->analyseFile(
            $file,
            [$file => true],
            new DirectRuleRegistry([]),
            new CollectorRegistry([]),
            null,
        );

        self::assertSame([], $result->getErrors());

        return $result->getValueDependencies()['dependents'][$file]['analysis'] ?? [];
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [
            dirname(__DIR__) . '/phpstan-tests.neon',
            dirname(__DIR__) . '/Type/data/config-dynamic-relations.neon',
        ];
    }
}
