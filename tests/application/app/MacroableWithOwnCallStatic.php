<?php

declare(strict_types=1);

namespace App;

use Illuminate\Support\Traits\Macroable;

/** A singleton style class that forwards static calls to its instance. */
class MacroableWithOwnCallStatic
{
    use Macroable;

    /** @param array<mixed> $parameters */
    public static function __callStatic(string $method, array $parameters): mixed
    {
        return (new static())->__call($method, $parameters);
    }
}
