<?php

use App\User;

User::query()->touch();
User::query()->touch('email_verified_at');
User::query()->touch(['created_at', 'updated_at']);
User::query()->touch('foo');
User::query()->touch(['foo']);
