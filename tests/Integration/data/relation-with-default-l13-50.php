<?php

namespace RelationWithDefaultIntegration;

use App\Address;
use App\Car;
use App\Comment;
use App\Mechanic;
use App\Post;
use App\User;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough;
use Illuminate\Database\Eloquent\Relations\Relation;

/** @return Relation<User, Post, User|null> */
function author(Post $post): Relation
{
    return $post->user()->withDefault();
}

/** @return HasOneOrMany<Address, User, Address|null> */
function address(User $user): HasOneOrMany
{
    return $user->oneAddress()->withDefault();
}

/** @return HasOneOrManyThrough<Car, Mechanic, User, Car|null> */
function car(User $user): HasOneOrManyThrough
{
    return $user->car()->withDefault();
}

function query(Comment $comment): void
{
    Comment::query()->whereHasMorph($comment->commentable()->withDefault(), [Post::class]);
}
