<?php

declare(strict_types=1);

namespace Tests\Rules;

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Routing\Router;
use Larastan\Larastan\Collectors\UsedRouteNameCollector;
use Larastan\Larastan\Rules\NoUndefinedRouteNamesRule;
use Larastan\Larastan\Support\RouteNameResultCacheValueExtension;
use PhpParser\Node\Expr\CallLike;
use PHPStan\Analyser\DependencyTracker;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tests\TestConfig;

use function array_map;
use function range;

/** @extends RuleTestCase<NoUndefinedRouteNamesRule> */
final class NoUndefinedRouteNamesRuleTest extends RuleTestCase
{
    private const TRAIT_FILE = __DIR__ . '/data/UndefinedRouteNamesTrait.php';

    private const FILES = [__DIR__ . '/data/UndefinedRouteNames.php', self::TRAIT_FILE];

    protected function getRule(): Rule
    {
        $application = new Container();
        $application->instance('router', $router = new Router(new Dispatcher(), $application));

        $router->get('employees', 'EmployeeController@index')->name('employees.index');
        $router->getRoutes()->refreshNameLookups();

        self::getContainer()->getByType(RouteNameResultCacheValueExtension::class)->setContainer($application);

        return self::getContainer()->getByType(NoUndefinedRouteNamesRule::class);
    }

    /** @return array<Collector<CallLike, mixed>> */
    protected function getCollectors(): array
    {
        return [self::getContainer()->getByType(UsedRouteNameCollector::class)];
    }

    public function testRule(): void
    {
        $this->analyse(self::FILES, [
            /** @see ../application/resources/views/route-names.blade.php */
            ['Route "employees.indx" is not defined.', 2],
            ['Route "employees.new" is not defined.', 3],
            ['Route "employees.lst" is not defined.', 7],
            ['Route "login" is not defined.', 29],

            ['Route "employees.trait" is not defined.', 18],
            ...array_map(static fn (int $line): array => ['Route "employees.indx" is not defined.', $line], range(31, 47)),
            ['Route "employees.new" is not defined.', 48],
            ['Route "employees.lst" is not defined.', 48],
            ['Route "login" is not defined.', 95],
            ['Route "login" is not defined.', 98],
            ['Route "register" is not defined.', 100],
            ['Route "login" is not defined.', 107],
        ]);
    }

    public function testReportsTheFileOfTheTrait(): void
    {
        foreach ($this->gatherAnalyserErrors(self::FILES) as $error) {
            $this->assertSame($error->getMessage() === 'Route "employees.trait" is not defined.', $error->getFile() === self::TRAIT_FILE);
        }
    }

    public function testTracksTheUsedRouteNamesAndTheViews(): void
    {
        $tracked = [];
        $scope   = $this->createStubForIntersectionOfInterfaces([Scope::class, DependencyTracker::class]);
        $scope->method('trackValueDependency')->willReturnCallback(static function (string $extension, string $key) use (&$tracked): void {
            $tracked[] = [$extension, $key];
        });
        $scope->method('trackDirectoryDependency')->willReturnCallback(static function (string $directory, string $pattern) use (&$tracked): void {
            $tracked[] = $pattern;
        });

        $usedRouteNames = ['EmployeeController.php' => [UsedRouteNameCollector::class => [['employees.index', 12, null]]]];

        $this->getRule()->processNode(new CollectedDataNode($usedRouteNames, false), $scope);

        $this->assertContains('*.blade.php', $tracked);
        $this->assertContains([RouteNameResultCacheValueExtension::class, 'employees.index'], $tracked);
        $this->assertContains([RouteNameResultCacheValueExtension::class, 'employees.indx'], $tracked);
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [TestConfig::EXTENSION];
    }
}
