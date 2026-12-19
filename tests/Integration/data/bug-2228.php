<?php

namespace Bug2228;

use Illuminate\Database\Eloquent\Model;

/** The table is only defined in tests/application/database/schema/pgsql-schema.sql. */
class Setting extends Model
{
    protected $table = 'postgres_settings';
}

function key(Setting $setting): string
{
    return $setting->uuid . $setting->key . $setting->expires_at;
}

function isActive(Setting $setting): bool
{
    return $setting->active;
}

function value(Setting $setting): string
{
    return $setting->value;
}

function typo(Setting $setting): string
{
    return $setting->keyy;
}

function query(): void
{
    Setting::query()->where('key', 'theme')->first();
    Setting::query()->where('keyy', 'theme')->first();
}
