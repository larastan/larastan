<?php

use App\User;

User::query()->chunkById(100, fn () => null, 'id');
User::query()->chunkById(100, fn () => null, 'foo');
User::query()->chunkByIdDesc(100, fn () => null, 'foo');
User::query()->eachById(fn () => null, 100, 'foo');
User::query()->lazyById(100, 'foo');
User::query()->lazyByIdDesc(100, 'foo');
User::chunkById(100, fn () => null, 'foo');
(new User())->accounts()->chunkById(100, fn () => null, 'foo');
(new User())->roles()->chunkById(100, fn () => null, 'foo');
(new User())->roles()->eachById(fn () => null, 100, 'foo');
(new User())->roles()->lazyById(100, 'foo');
(new User())->transactions()->chunkById(100, fn () => null, 'foo');
(new User())->transactions()->eachById(fn () => null, 100, 'foo');
