<?php

namespace ModelPropertyNewModelInstance;

use App\User;

/** @param array<string, mixed> $validatedAttributes */
function newUserModels(array $validatedAttributes): void
{
    $builder = User::query();
    $builder->newModelInstance(['emaiil' => 'taylor@example.com']);
    $builder->newModelInstance(attributes: ['email' => 'taylor@example.com']);
    $builder->newModelInstance();
    $builder->newModelInstance($validatedAttributes);
    $builder->newModelInstance([123 => 'positional']);
}
