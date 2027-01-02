<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Larastan\Larastan\Support\RouteNameResultCacheValueExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(RouteNameResultCacheValueExtension::class)]
final class RouteNameResultCacheValueExtensionTest extends TestCase
{
    private Router $router;

    private RouteNameResultCacheValueExtension $extension;

    protected function setUp(): void
    {
        parent::setUp();

        $application = new Container();
        $application->instance('router', $this->router = new Router(new Dispatcher(), $application));

        $this->extension = new RouteNameResultCacheValueExtension();
        $this->extension->setContainer($application);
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

        $routes = $this->router->getRoutes();
        self::assertInstanceOf(RouteCollection::class, $routes);
        $this->router->setCompiledRoutes($routes->compile());

        self::assertTrue($this->extension->isDefined('employees.index'));
        self::assertFalse($this->extension->isDefined('payslips.index'));
    }

    #[Test]
    public function it_reports_every_name_when_there_are_no_named_routes(): void
    {
        self::assertFalse($this->extension->isDefined('employees.index'));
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
