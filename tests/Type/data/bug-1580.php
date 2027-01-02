<?php

namespace Bug1580;

use App\User;

use function PHPStan\Testing\assertType;

function test(User $user): void
{
    assertType('Illuminate\Support\Carbon|null', $user->created_at);
    assertType('Illuminate\Support\Carbon', $user->date);
    assertType('Illuminate\Support\Carbon', $user->datetime);
}
