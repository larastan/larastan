<?php

namespace ModelPropertyJsonPath;

use App\User;

function queryJsonColumn(): void
{
    User::query()->where('meta->theme', 'dark');
    User::query()->where('users.meta->mail->daily', true);
    User::query()->where('meta->tags[0]', 'php');
    User::query()->where('meta->example.com', 'yes');
    User::query()->where(['meta->theme' => 'dark']);
    User::query()->get(['id', 'meta->theme as theme', 'users.meta->theme as user_theme']);
    User::query()->update(['meta->theme' => 'light']);

    User::query()->where('foo->theme', 'dark');
    User::query()->where('users.foo->theme', 'dark');
    User::query()->get(['id', 'foo->theme as theme']);
    User::query()->update(['foo->theme' => 'light']);
}

function updateJsonColumn(User $user): void
{
    $user->update(['meta->theme' => 'light']);

    $user->update(['foo->theme' => 'light']);
}
