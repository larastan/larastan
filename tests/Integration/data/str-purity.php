<?php

namespace StrPurityIntegration;

use Illuminate\Support\Str;

/** @phpstan-pure */
function after(string $value): string
{
    return Str::after($value, ':');
}

/** @phpstan-pure */
function before(string $value): string
{
    return Str::before($value, ':');
}

/**
 * @phpstan-pure
 *
 * @param list<string> $needles
 */
function contains(string $value, string $needle, array $needles): bool
{
    return Str::contains($value, $needle) || Str::contains($value, $needles, ignoreCase: false);
}

/**
 * @phpstan-pure
 *
 * @param list<string> $needles
 */
function endsWith(string $value, string $needle, array $needles): bool
{
    return Str::endsWith($value, $needle) || Str::endsWith($value, $needles);
}

/**
 * @phpstan-pure
 *
 * @param list<string> $patterns
 */
function isMatch(string $value, string $pattern, array $patterns): bool
{
    return Str::isMatch($pattern, $value) || Str::isMatch($patterns, $value);
}

/** @phpstan-pure */
function length(string $value): int
{
    return Str::length($value, 'UTF-8') + Str::length(encoding: 'UTF-8', value: $value);
}

/** @phpstan-pure */
function lower(string $value): string
{
    return Str::lower($value);
}

/** @phpstan-pure */
function lowerThroughAlias(string $value): string
{
    return \Str::lower($value);
}

/** @phpstan-pure */
function match_(string $value, string $pattern): string
{
    return Str::match($pattern, $value);
}

/** @phpstan-pure */
function squish(string $value): string
{
    return Str::squish($value);
}

/**
 * @phpstan-pure
 *
 * @param list<string> $needles
 * @param string|list<string> $needleOrNeedles
 */
function startsWith(string $value, string $needle, array $needles, string|array $needleOrNeedles): bool
{
    return Str::startsWith($value, $needle) || Str::startsWith($value, $needles) || Str::startsWith($value, $needleOrNeedles);
}

/** @phpstan-pure */
function substr(string $value, int $start, int|null $length): string
{
    return Str::substr($value, $start) . Str::substr($value, $start, $length, 'UTF-8');
}

/** @phpstan-pure */
function take(string $value, int $limit): string
{
    return Str::take($value, $limit);
}

/** @phpstan-pure */
function trim(string $value): string
{
    return Str::trim($value) . Str::trim($value, '/');
}

/** @phpstan-pure */
function upper(string $value): string
{
    return Str::upper($value);
}
