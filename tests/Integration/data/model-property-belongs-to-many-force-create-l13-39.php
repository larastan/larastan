<?php

/** @var \App\Role $role */
$role->users()->forceCreate(['foo' => 'bar']);
$role->users()->forceCreateQuietly(['foo' => 'bar']);
$role->users()->restoreOrCreate(['foo' => 'bar']);
$role->users()->restoreOrCreate(['email' => 'taylor@example.com'], ['foo' => 'bar']);
$role->users()->restoreOrCreate(['email' => 'taylor@example.com'], fn () => ['foo' => 'bar']);
$role->users()->createOrRestore(['foo' => 'bar']);
$role->users()->createOrRestore(['email' => 'taylor@example.com'], ['foo' => 'bar']);
$role->users()->createOrRestore(['email' => 'taylor@example.com'], fn () => ['foo' => 'bar']);

$role->users()->forceCreate(['name' => 'Taylor'], ['active' => true]);
$role->users()->forceCreateQuietly(['name' => 'Taylor'], ['active' => true]);
$role->users()->restoreOrCreate(['email' => 'taylor@example.com'], ['name' => 'Taylor'], ['active' => true]);
$role->users()->restoreOrCreate(['email' => 'taylor@example.com'], fn () => ['name' => 'Taylor']);
$role->users()->createOrRestore(['email' => 'taylor@example.com'], ['name' => 'Taylor'], ['active' => true]);
$role->users()->createOrRestore(['email' => 'taylor@example.com'], fn () => ['name' => 'Taylor']);
