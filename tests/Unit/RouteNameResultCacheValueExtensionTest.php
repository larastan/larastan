<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Larastan\Larastan\Support\RouteNameResultCacheValueExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(RouteNameResultCacheValueExtension::class)]
final class RouteNameResultCacheValueExtensionTest extends TestCase
{
    private Container $application;

    private Router $router;

    private RouteNameResultCacheValueExtension $extension;

    protected function setUp(): void
    {
        parent::setUp();

        $this->application = new Container();
        $this->application->instance('router', $this->router = new Router(new Dispatcher(), $this->application));

        $this->extension = new RouteNameResultCacheValueExtension();
        $this->extension->setContainer($this->application);
    }

    #[Test]
    public function it_changes_the_value_when_the_route_is_added_or_removed(): void
    {
        $this->registerRoutes('employees.index');
        self::assertSame('undefined', $this->extension->getValue('payslips.index'));

        $this->registerRoutes('employees.index', 'payslips.index');
        self::assertSame('defined', $this->extension->getValue('payslips.index'));

        $this->registerRoutes('employees.index', 'payslips.list');
        self::assertSame('undefined', $this->extension->getValue('payslips.index'));
    }

    #[Test]
    public function it_reads_cached_routes(): void
    {
        $this->registerRoutes('employees.index');
        $this->router->setCompiledRoutes($this->router->getRoutes()->compile());

        self::assertTrue($this->extension->isDefined('employees.index'));
        self::assertFalse($this->extension->isDefined('payslips.index'));
    }

    #[Test]
    #[DataProvider('packageRouteNames')]
    public function it_asks_the_url_generator_for_the_routes_of_packages(string $name, bool $isDefined): void
    {
        $this->registerRoutes('employees.index');

        $url = new UrlGenerator($this->router->getRoutes(), new Request());
        $url->resolveMissingNamedRoutesUsing(static fn (string $name): string|null => match ($name) {
            'page' => '/page',
            'page.with.parameters' => throw new UrlGenerationException(),
            default => null,
        });
        $this->application->instance('url', $url);

        self::assertSame($isDefined, $this->extension->isDefined($name));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function packageRouteNames(): iterable
    {
        yield 'page' => ['page', true];
        yield 'page with parameters' => ['page.with.parameters', true];
        yield 'unknown page' => ['unknown', false];
    }

    #[Test]
    public function it_defines_every_name_when_there_is_nothing_to_compare_it_with(): void
    {
        self::assertTrue($this->extension->isDefined('employees.index'));

        $this->application->forgetInstance('router');

        self::assertTrue($this->extension->isDefined('employees.index'));
    }

    private function registerRoutes(string ...$names): void
    {
        $this->router->setRoutes(new RouteCollection());

        foreach ($names as $name) {
            $this->router->get($name, 'Controller@index')->name($name);
        }

        $this->router->getRoutes()->refreshNameLookups();
    }
}
