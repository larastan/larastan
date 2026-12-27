<?php

namespace ArrEverySomeStub;

use App\User;
use Illuminate\Support\Arr;

use function PHPStan\Testing\assertType;

/**
 * @param array<string, int> $scores
 * @param list<User> $users
 */
function test(array $scores, array $users): void
{
    assertType('bool', Arr::every($scores, static function ($value, $key): bool {
        assertType('int', $value);
        assertType('string', $key);

        return $value >= 60;
    }));

    assertType('bool', Arr::some($users, static function ($user, $key): bool {
        assertType('App\User', $user);
        assertType('int<0, max>', $key);

        return $user->email !== '';
    }));

    assertType('bool', Arr::every($scores, static fn (int $value, string $key): bool => $key !== '' && $value >= 60));
    assertType('bool', Arr::some($users, static fn (User $user): bool => $user->email !== ''));
}
