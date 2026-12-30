<?php

namespace ModelPropertyJsonPathAttributes;

use App\User;

function checkJsonAttributes(User $user): void
{
    $user->setAttribute('meta->theme', 'dark');
    $user->forceFill(['meta->theme' => 'light']);
    $user->getAttribute('meta');
    $user->isDirty('meta');

    $user->getAttribute('meta->theme');
    $user->isDirty('meta->theme');
    $user->isClean(['meta->theme']);
    $user->wasChanged('meta->www.example.com');
}
