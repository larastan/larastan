<?php

declare(strict_types=1);

namespace RelationAggregateDependency;

use App\User;

function readAggregate(User $user): mixed
{
    return $user->accounts_sum_id;
}
