<?php

namespace HasOneRelationsL1350;

use App\ChildUser;
use App\Post;
use App\User;
use Illuminate\Database\Eloquent\Model;

use function PHPStan\Testing\assertType;

class Test extends Model
{
    public function test(User $user, ChildUser $child, Post $post): void
    {
        assertType('Illuminate\Database\Eloquent\Relations\HasOne<App\Address, App\ChildUser, App\Address|null>', $child->oneAddress());
        assertType('Illuminate\Database\Eloquent\Relations\HasOne<App\Address, App\User, App\Address|null>', $user->oneAddress());
        assertType('Illuminate\Database\Eloquent\Relations\HasOne<App\Address, App\User, App\Address|null>', $user->oneAddress()->where('zip'));
        assertType('Illuminate\Database\Eloquent\Relations\HasOne<App\Address, App\User, App\Address|null>', $user->oneAddress()->orderBy('zip'));
        assertType('Illuminate\Database\Eloquent\Relations\HasOneThrough<App\Car, App\Mechanic, App\User, App\Car|null>', $user->car());
        assertType('Illuminate\Database\Eloquent\Relations\HasOneThrough<App\Part, App\Mechanic, App\User, App\Part|null>', $user->firstPart());
        assertType('Illuminate\Database\Eloquent\Relations\MorphOne<App\Image, App\Post, App\Image|null>', $post->image());
        assertType('Illuminate\Database\Eloquent\Relations\MorphOne<App\Comment, App\Post, App\Comment|null>', $post->latestComment());
        assertType('Illuminate\Database\Eloquent\Relations\HasOne<App\User, $this(HasOneRelationsL1350\Test), App\User|null>', $this->hasOne(User::class)->active());
    }
}
