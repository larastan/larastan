<?php

namespace ArrPredicateArguments;

use Illuminate\Support\Arr;

/** @param array<string, int> $scores */
function checkCallback(array $scores): void
{
    Arr::every($scores, static fn (string $value, int $key): bool => $value !== '' && $key > 0);
}
