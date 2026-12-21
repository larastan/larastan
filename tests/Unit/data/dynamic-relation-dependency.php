<?php

namespace DynamicRelationDependency;

use App\User;

function usesDynamicRelation(User $user): int
{
    return $user->dynamicPosts()->count();
}
