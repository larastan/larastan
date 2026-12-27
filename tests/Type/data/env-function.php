<?php

namespace EnvFunction;

use function PHPStan\Testing\assertType;

function test(): void
{
    assertType('bool|string|null', env('foo'));
    assertType('bool|string|null', env('foo', null));
    assertType('bool|string|null', env('foo', 'bar'));
    assertType('120|bool|string|null', env('foo', 120));
}
