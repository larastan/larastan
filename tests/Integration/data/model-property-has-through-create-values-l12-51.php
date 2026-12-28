<?php

/** @var \App\User $user */
$user->transactions()->firstOrCreate([], ['foo' => 'bar']);
$user->transactions()->firstOrCreate([], fn () => ['foo' => 'bar']);
$user->transactions()->createOrFirst([], ['foo' => 'bar']);
$user->transactions()->createOrFirst([], fn () => ['foo' => 'bar']);

/** @var \Illuminate\Database\Eloquent\Relations\HasManyThrough<\App\Account, \App\User, \App\Role> $accounts */
$accounts->firstOrCreate(['name' => 'foo'], fn () => ['active' => '1']);
$accounts->createOrFirst(['name' => 'foo'], fn () => ['active' => '1']);
