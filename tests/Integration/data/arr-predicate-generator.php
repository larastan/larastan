<?php

namespace ArrPredicateArguments;

use Generator;
use Illuminate\Support\Arr;

/** @param Generator<string, int> $stream */
function checkGenerator(Generator $stream): void
{
    Arr::some($stream, static fn (int $score): bool => $score >= 60);
}
