<?php

namespace RelationWithDefault;

use App\Comment;
use App\Post;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

use function PHPStan\Testing\assertType;

class Article extends Model
{
    /** @return BelongsTo<User, $this, User> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault();
    }

    /** @return MorphTo<Model, $this, Model> */
    public function subject(): MorphTo
    {
        return $this->morphTo()->withDefault();
    }
}

function test(Article $article, User $user, Post $post, Comment $comment, bool $enabled): void
{
    assertType('App\User', $article->author);
    assertType('Illuminate\Database\Eloquent\Model', $article->subject);
    assertType('App\User|null', $article->author()->first());
    assertType('App\User|null', $article->author()->withDefault(false)->getResults());
    assertType('Illuminate\Database\Eloquent\Model|null', $article->subject()->withDefault([])->getResults());

    assertType('App\User|null', $post->user);
    assertType('App\User', $post->user()->withDefault()->getResults());
    assertType('App\User|null', $post->user()->withDefault($enabled)->getResults());
    assertType('Illuminate\Database\Eloquent\Model', $comment->commentable()->withDefault()->getResults());
    assertType('App\Address', $user->oneAddress()->withDefault()->getResults());
    assertType('App\Car', $user->car()->withDefault()->getResults());
    assertType('App\Image', $post->image()->withDefault()->getResults());
}
