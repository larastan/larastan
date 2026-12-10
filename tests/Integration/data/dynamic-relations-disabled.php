<?php

namespace DynamicRelationsDisabledIntegration;

use App\User;

function registeredButDisabled(User $user): void
{
    $user->dynamicPosts();
    $posts = $user->dynamicPosts;
    User::with('dynamicPosts');
}
