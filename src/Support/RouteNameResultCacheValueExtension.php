<?php

declare(strict_types=1);

namespace Larastan\Larastan\Support;

use Illuminate\Routing\Router;
use Larastan\Larastan\Concerns\HasContainer;
use PHPStan\Analyser\ResultCache\ResultCacheValueExtension;
use PHPStan\DependencyInjection\AutowiredService;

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

    public function isDefined(string $name): bool
    {
        $router = $this->resolve('router');

        return ! $router instanceof Router || $router->getRoutes()->hasNamedRoute($name);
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
}
