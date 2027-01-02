<?php

namespace Bug1580;

use App\User;
use Carbon\Carbon as BaseCarbon;
use Illuminate\Support\Carbon;

function getCreatedAt(User $user): ?Carbon
{
    return $user->created_at;
}

function setDates(User $user): void
{
    $user->created_at = Carbon::now();
    $user->created_at = BaseCarbon::now();
    $user->date       = BaseCarbon::now();
    $user->datetime   = BaseCarbon::now();
}
