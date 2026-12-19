<?php

namespace ModelFactories;

use App\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Eloquent\Model;

function test(): void {
    User::factory()->create(new Sequence());
    User::factory()->createQuietly(new Sequence());
    User::factory()->make(new Sequence());
    User::factory()->afterCreating(function (User $user, ?Model $parent): void {});
}
