<?php

declare(strict_types=1);

namespace Tests\Rules\Data\UndefinedRouteNames\Concerns;

function to_route(string $name): string
{
    return $name;
}

trait RedirectsToEmployees
{
    public function redirectToEmployees(): void
    {
        to_route('not.the.laravel.function');

        route('employees.trait');
    }
}
