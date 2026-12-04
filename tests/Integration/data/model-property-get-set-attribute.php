<?php

namespace ModelPropertyGetSetAttribute;

use App\User;
use Illuminate\Database\Eloquent\Model;

function readAndWriteUser(User $user): void
{
    $user->getAttribute('foo');
    $user->setAttribute('foo', 'bar');

    $user->getAttribute('email');
    $user->getAttribute('accounts');
    $user->getAttribute('only_available_with_accessor');
    $user->getAttribute('propertyDefinedOnlyInAnnotation');
    $user->setAttribute('email', 'taylor@example.com');
    $user->setAttribute('name', 'Taylor');
}

function readAndWriteDynamicKey(User $user, string $key): void
{
    $user->getAttribute($key);
    $user->setAttribute($key, 'bar');
}

class AttributesOnModel extends Model
{
    public function foo(): void
    {
        $this->getAttribute('foo');
        $this->setAttribute('foo', 'bar');
    }
}
