<?php

declare(strict_types=1);

namespace Larastan\Larastan\Support;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Router;
use Larastan\Larastan\Concerns\HasContainer;
use PHPStan\Analyser\ResultCache\ResultCacheValueExtension;
use PHPStan\DependencyInjection\AutowiredService;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Throwable;

/**
 * Whether a route name is defined in the booted application. The key is the route name.
 *
 * Only a rule on collected data can depend on this value: PHPStan compares its values after the
 * bootstrap files have run. The values of the analysed files are compared before that, when the
 * application is not booted yet.
 *
 * @internal
 */
#[AutowiredService]
final class RouteNameResultCacheValueExtension implements ResultCacheValueExtension
{
    use HasContainer;

    /** Every name counts as defined when there are no named routes to compare it with, for example in a package. */
    public function isDefined(string $name): bool
    {
        $router = $this->resolve('router');

        if (! $router instanceof Router) {
            return true;
        }

        $routes = $router->getRoutes();

        return $routes->hasNamedRoute($name) || $routes->getRoutesByName() === [] || $this->isResolvedByUrlGenerator($name);
    }

    public function getValue(string $key): string
    {
        return $this->isDefined($key) ? 'defined' : 'undefined';
    }

    public function keyToResultCache(string $key): string
    {
        return $key;
    }

    public function keyFromResultCache(string $storedKey): string
    {
        return $storedKey;
    }

    /**
     * The pages of packages such as Laravel Folio are not in the route collection, their names are
     * found with URL::resolveMissingNamedRoutesUsing().
     */
    private function isResolvedByUrlGenerator(string $name): bool
    {
        $url = $this->resolve('url');

        if (! $url instanceof UrlGenerator) {
            return false;
        }

        try {
            $url->route($name);
        } catch (RouteNotFoundException) {
            return false;
        } catch (Throwable) {
            // the page exists, but needs parameters
        }

        return true;
    }
}
