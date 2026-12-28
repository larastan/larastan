<?php

/** @var \App\User $user */
$user->transactions()->findOrNew(1, ['foo']);
$user->transactions()->findOrNew(1);
$user->transactions()->findOrNew([1], ['id']);
