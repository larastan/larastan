<?php

namespace DynamicRelationDependency;

use App\Team;

function usesModelWithoutDynamicRelations(Team $team): mixed
{
    return $team->getKey();
}
