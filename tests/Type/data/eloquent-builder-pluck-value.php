<?php

declare(strict_types=1);

namespace EloquentBuilderPluckValue;

use App\Post;
use App\User;
use Illuminate\Support\Facades\DB;

use function PHPStan\Testing\assertType;

/** @param class-string<User> $userClass */
function test(User $user, string $userClass, bool $flag, string $column): void
{
    assertType('Illuminate\Support\Collection<int, string>', User::query()->pluck('email'));
    assertType('Illuminate\Support\Collection<int, string>', User::pluck('email'));
    assertType('Illuminate\Support\Collection<int, string>', $userClass::pluck('email'));
    assertType('Illuminate\Support\Collection<int, string>', User::query()->where('id', 1)->pluck('email'));
    assertType('Illuminate\Support\Collection<int, string>', Post::query()->pluck('name'));
    assertType('Illuminate\Support\Collection<int, App\Casts\BackedEnumeration>', User::query()->pluck('backed_enum'));
    assertType('Illuminate\Support\Collection<int, int<0, max>|string>', User::query()->pluck($flag ? 'id' : 'email'));
    assertType('Illuminate\Support\Collection<(int|string), string>', User::query()->pluck('email', 'id'));
    assertType('Illuminate\Support\Collection<(int|string), string>', User::query()->pluck(key: 'id', column: 'email'));
    assertType('Illuminate\Support\Collection<(int|string), int<0, max>>', User::query()->pluck('id', 'email'));
    assertType('Illuminate\Support\Collection<(int|string), int>', User::query()->pluck('stringButInt', 'stringButInt'));
    assertType('Illuminate\Support\Collection<int, string>', User::query()->pluck('email', null));
    assertType('Illuminate\Support\Collection<(int|string), string>', User::query()->pluck('email', $column));
    assertType('Illuminate\Support\Collection<int, int<0, max>>', $user->accounts()->pluck('id'));

    assertType('Illuminate\Support\Collection<(int|string), mixed>', User::query()->pluck($column));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', User::pluck($column));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', User::query()->pluck('users.email'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', User::query()->pluck('email as address'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', User::query()->pluck(DB::raw('email')));

    assertType('string|null', User::query()->value('email'));
    assertType('string|null', User::value('email'));
    assertType('int<0, max>|string|null', User::query()->value($flag ? 'id' : 'email'));
    assertType('string', User::query()->valueOrFail('email'));
    assertType('string', User::query()->soleValue('email'));
    assertType('string', User::soleValue('email'));
    assertType('int<0, max>|null', $user->accounts()->value('id'));

    assertType('mixed', User::query()->value($column));
    assertType('mixed', User::query()->value('users.email'));
    assertType('mixed', User::query()->value(DB::raw('email')));
}
