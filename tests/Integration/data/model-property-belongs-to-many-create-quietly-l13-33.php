<?php

/** @var \App\User $user */
$user->roles()->createQuietly(['foo' => 'bar']);
$user->roles()->createManyQuietly([['foo' => 'bar']]);

$user->roles()->createQuietly(['name' => 'admin'], ['active' => true]);
$user->roles()->createManyQuietly([['name' => 'admin']], [['active' => true]]);
