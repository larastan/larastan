<?php

namespace ModelPropertySyncOriginal;

use App\User;

/** @param list<string> $attributes */
function checkUser(User $user, string $attribute, array $attributes): void
{
    $user->syncOriginalAttribute('emaiil');
    $user->syncOriginalAttributes('emaiil');
    $user->syncOriginalAttributes(['name', 'emaiil']);
    $user->syncOriginalAttribute('meta->theme');
    $user->syncOriginalAttributes(['meta->theme']);

    $user->syncOriginalAttribute(attribute: 'email')->syncOriginalAttributes(['name', 'meta']);
    $user->syncOriginalAttributes(attributes: 'email')->syncOriginalAttribute('meta');
    $user->syncOriginalAttributes('name', 'email');
    $user->syncOriginalAttribute($attribute);
    $user->syncOriginalAttributes($attribute);
    $user->syncOriginalAttributes($attributes);
}
