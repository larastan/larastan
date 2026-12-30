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
    assertType('Illuminate\Database\Eloquent\Relations\BelongsTo<App\Address, App\User>', $user->dynamicAddress());
    assertType('App\Address|null', $user->dynamicAddress);

    // The closure is inferred in the class defining it, so self is not the model.
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Address, App\User>', $user->dynamicAddresses());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\Address>', $user->dynamicAddresses);

    assertType('Illuminate\Database\Eloquent\Relations\BelongsTo<App\Group, App\User>', $user->dynamicUntyped());
    assertType('App\Group|null', $user->dynamicUntyped);
    assertType('Illuminate\Database\Eloquent\Relations\BelongsTo<App\Group, App\ChildUser>', $childUser->dynamicUntyped());

    assertType('mixed', $user->dynamicUninferable());
    assertType('mixed', $user->dynamicUninferable);

    // As in Model::__call(), a relation precedes the builder but not increment().
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Post, App\User>', $user->latest());
    assertType('int|false', $user->increment('id'));

    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Post, App\User>', $childUser->dynamicPosts());
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Post, App\ChildUser>', $childUser->dynamicChildOnly());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\Post>', $childUser->dynamicChildOnly);
}
