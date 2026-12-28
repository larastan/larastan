<?php

/** @var \App\User $user */
$user->accounts()->restoreOrCreate(['foo' => 'bar']);
$user->accounts()->restoreOrCreate(['name' => 'foo'], ['foo' => 'bar']);
$user->accounts()->restoreOrCreate(['name' => 'foo'], fn () => ['foo' => 'bar']);
$user->accounts()->createOrRestore(['foo' => 'bar']);
$user->accounts()->createOrRestore(['name' => 'foo'], ['foo' => 'bar']);
$user->accounts()->createOrRestore(['name' => 'foo'], fn () => ['foo' => 'bar']);
$user->transactions()->restoreOrCreate(['foo' => 'bar']);
$user->transactions()->restoreOrCreate([], ['foo' => 'bar']);
$user->transactions()->restoreOrCreate([], fn () => ['foo' => 'bar']);
$user->transactions()->createOrRestore(['foo' => 'bar']);
$user->transactions()->createOrRestore([], ['foo' => 'bar']);
$user->transactions()->createOrRestore([], fn () => ['foo' => 'bar']);

$user->accounts()->restoreOrCreate(['name' => 'foo'], ['active' => '1']);
$user->accounts()->restoreOrCreate(['name' => 'foo'], fn () => ['active' => '1']);
$user->accounts()->createOrRestore(['name' => 'foo'], ['active' => '1']);
$user->accounts()->createOrRestore(['name' => 'foo'], fn () => ['active' => '1']);

/** @var \Illuminate\Database\Eloquent\Relations\HasManyThrough<\App\Account, \App\User, \App\Role> $accounts */
$accounts->restoreOrCreate(['name' => 'foo'], ['active' => '1']);
$accounts->restoreOrCreate(['name' => 'foo'], fn () => ['active' => '1']);
$accounts->createOrRestore(['name' => 'foo'], ['active' => '1']);
$accounts->createOrRestore(['name' => 'foo'], fn () => ['active' => '1']);
