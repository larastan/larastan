<?php

namespace DynamicRelationsIntegration;

use App\ChildUser;
use App\Post;
use App\Team;
use App\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

function registered(User $user, ChildUser $childUser): void
{
    $user->dynamicPosts()->latest();
    $user->dynamicPosts->first()?->getKey();
    $user->dynamicAddress?->getKey();
    $childUser->dynamicPosts()->latest();
    $childUser->dynamicChildOnly()->latest();

    User::with('dynamicPosts');
    User::with(['dynamicPosts' => function (HasMany $relation): void {}]);
    User::withCount('dynamicPosts');
    User::whereHas('dynamicPosts', fn ($query) => $query->latest());
    acceptsPosts($user->dynamicPosts());
    User::with('dynamicUntyped');
    $user->dynamicUntyped()->first();
}

function notRegistered(User $user, Team $team): void
{
    $team->dynamicPosts();
    $posts = $team->dynamicPosts;
    Team::with('dynamicPosts');
    $user->dynamicChildOnly();
    User::with(['dynamicPosts' => function (BelongsTo $relation): void {}]);
}

/** @param HasMany<Post, User> $relation */
function acceptsPosts(HasMany $relation): void
{
}
