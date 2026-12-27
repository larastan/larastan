<?php

namespace ArrEverySomeIterableStub;

use Generator;
use Illuminate\Support\Arr;

use function PHPStan\Testing\assertType;

/** @param Generator<string, int> $scores */
function test(Generator $scores): void
{
    assertType('bool', Arr::some($scores, static function ($value, $key): bool {
        assertType('int', $value);
        assertType('string', $key);

        return $value >= 60;
    }));

    assertType('bool', Arr::every($scores, static fn (int $value): bool => $value >= 60));
}
