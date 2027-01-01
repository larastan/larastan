<?php

namespace Auth;

use App\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Auth\TokenGuard;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\Auth;

use function PHPStan\Testing\assertType;

abstract class CustomGuard implements Guard
{
    public function authenticate(): bool
    {
        return true;
    }
}

function test(User $user, string $guard, CustomGuard $customGuard): void
{
    assertType('App\Admin|App\User|null', Auth::user());
    assertType('App\Admin|App\User', Auth::authenticate());
    assertType('bool', Auth::check());
    assertType('int|string|null', Auth::id());
    assertType('null', Auth::guard()->logout());
    assertType(SessionGuard::class, Auth::guard('web'));
    assertType(SessionGuard::class, Auth::guard('admin'));
    assertType(TokenGuard::class, Auth::guard('api'));
    assertType(StatefulGuard::class, Auth::guard('passport'));
    assertType(StatefulGuard::class, Auth::guard('undefined'));
    assertType(StatefulGuard::class, Auth::guard($guard));
    assertType('App\User|null', Auth::guard('web')->user());
    assertType('App\Admin|null', Auth::guard('admin')->user());
    assertType('App\User', Auth::guard('web')->authenticate());
    assertType('App\Admin', Auth::guard('admin')->authenticate());
    assertType('null', Auth::guard()->login($user));
    assertType('bool', $customGuard->authenticate());
}
