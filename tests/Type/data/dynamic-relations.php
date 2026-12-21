<?php

namespace DynamicRelations;

use App\ChildUser;
use App\User;

use function PHPStan\Testing\assertType;

function test(User $user, ChildUser $childUser): void
{
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Post, App\User>', $user->dynamicPosts());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\Post>', $user->dynamicPosts);
    assertType('int<0, max>', $user->dynamic_posts_count);

    assertType('Illuminate\Database\Eloquent\Relations\HasOne<App\Address, App\User>', $user->dynamicAddress());
    assertType('App\Address|null', $user->dynamicAddress);

    assertType('mixed', $user->dynamicUntyped());
    assertType('mixed', $user->dynamicUntyped);

    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Post, App\User>', $childUser->dynamicPosts());
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Post, App\ChildUser>', $childUser->dynamicChildOnly());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\Post>', $childUser->dynamicChildOnly);
}
