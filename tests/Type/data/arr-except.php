<?php

namespace ArrExceptStub;

use App\User;
use Illuminate\Support\Arr;

use function PHPStan\Testing\assertType;

/**
 * @param array<string, int> $items
 * @param list<User> $users
 * @param array<string> $keys
 */
function test(array $items, array $users, array $keys): void
{
    assertType('array<string, int>', Arr::except($items, 'a'));
    assertType('array<string, int>', Arr::except($items, ['a', 'b']));
    assertType('array<string, int>', Arr::except($items, $keys));
    assertType('array<int<0, max>, App\User>', Arr::except($users, 0));
    assertType('array<int<0, max>, App\User>', Arr::except($users, [0, 1]));
}
