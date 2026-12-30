<?php

namespace HasOneRelations;

use App\ChildUser;
use App\Post;
use App\User;
use Illuminate\Database\Eloquent\Model;

use function PHPStan\Testing\assertType;

class Test extends Model
{
    public function test(User $user, ChildUser $child, Post $post): void
    {
        assertType('Illuminate\Database\Eloquent\Relations\HasOne<App\Address, App\ChildUser>', $child->oneAddress());
        assertType('Illuminate\Database\Eloquent\Relations\HasOne<App\Address, App\User>', $user->oneAddress());
        assertType('Illuminate\Database\Eloquent\Relations\HasOne<App\Address, App\User>', $user->oneAddress()->where('zip'));
        assertType('Illuminate\Database\Eloquent\Relations\HasOne<App\Address, App\User>', $user->oneAddress()->orderBy('zip'));
        assertType('Illuminate\Database\Eloquent\Relations\HasOneThrough<App\Car, App\Mechanic, App\User>', $user->car());
        assertType('Illuminate\Database\Eloquent\Relations\HasOneThrough<App\Part, App\Mechanic, App\User>', $user->firstPart());
        assertType('Illuminate\Database\Eloquent\Relations\MorphOne<App\Image, App\Post>', $post->image());
        assertType('Illuminate\Database\Eloquent\Relations\MorphOne<App\Comment, App\Post>', $post->latestComment());
        assertType('Illuminate\Database\Eloquent\Relations\HasOne<App\User, $this(HasOneRelations\Test)>', $this->hasOne(User::class)->active());
    }
}
