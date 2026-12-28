<?php

/** @var \App\User $user */
$user->transactions()->firstOrNew(['foo' => 'bar']);
$user->transactions()->firstOrNew([], ['foo' => 'bar']);
$user->transactions()->firstOrCreate(['foo' => 'bar']);
$user->transactions()->createOrFirst(['foo' => 'bar']);
$user->transactions()->updateOrCreate(['foo' => 'bar']);
$user->transactions()->updateOrCreate([], ['foo' => 'bar']);
$user->transactions()->firstWhere('foo', 'bar');
$user->transactions()->first(['foo']);
$user->transactions()->firstOrFail(['foo']);
$user->transactions()->firstOr(['foo'], fn () => null);
$user->transactions()->findSole(1, ['foo']);
$user->transactions()->findMany([1], ['foo']);
$user->transactions()->findOr(1, ['foo'], fn () => null);
$user->transactions()->lazyById(10, 'foo');
$user->transactions()->lazyByIdDesc(10, 'foo');
$user->car()->first(['foo']);
$user->accounts()->makeMany([['foo' => 'bar']]);

/** @var \Illuminate\Database\Eloquent\Relations\HasManyThrough<\App\Account, \App\User, \App\Role> $accounts */
$accounts->firstOrNew(['name' => 'foo'], ['active' => '1']);
$accounts->firstOrCreate(['accounts.name' => 'foo'], ['active' => '1']);
$accounts->createOrFirst(['name' => 'foo'], ['active' => '1']);
$accounts->updateOrCreate(['name' => 'foo'], ['active' => '1']);
$accounts->firstWhere('name', 'foo');
$accounts->firstWhere(['name' => 'foo']);
$accounts->firstWhere([['name', '=', 'foo']]);
$accounts->firstWhere(fn ($query) => $query->where('name', 'foo'));
$accounts->firstWhere(\Illuminate\Support\Facades\DB::raw('lower(name)'), 'foo');
$accounts->first();
$accounts->first(['id', 'accounts.name', 'users.email as user_email', \Illuminate\Support\Facades\DB::raw('1 as one')]);
$accounts->firstOrFail(['*']);
$accounts->firstOr(fn () => null);
$accounts->firstOr(['id'], fn () => null);
$accounts->findSole(1, ['id']);
$accounts->findMany([1], ['id']);
$accounts->findMany(collect([1]));
$accounts->findOr(1, fn () => null);
$accounts->findOr(1, ['id'], fn () => null);
$accounts->lazyById(10, 'accounts.id', 'id');
$accounts->lazyByIdDesc(10, 'id');
$user->accounts()->makeMany([['name' => 'foo']]);
$user->accounts()->makeMany(collect([['name' => 'foo']]));
