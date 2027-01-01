<?php

namespace StrImpurityIntegration;

use Generator;
use Illuminate\Support\Str;
use Stringable;

class CustomStr extends Str
{
    public static function substr($string, $start, $length = null, $encoding = 'UTF-8')
    {
        echo $string;

        return parent::substr($string, $start, $length, $encoding);
    }

    /** @phpstan-pure */
    public static function callsOverriddenMethodThroughParent(string $value): string
    {
        return parent::take($value, 1);
    }
}

/**
 * @phpstan-pure
 *
 * @param Generator<int, string> $generator
 */
function consumesGenerator(Generator $generator): bool
{
    return Str::contains('a', $generator)
        || Str::endsWith('a', $generator)
        || Str::isMatch($generator, 'a')
        || Str::startsWith('a', $generator);
}

/**
 * @phpstan-pure
 *
 * @param iterable<string> $iterable
 */
function mayConsumeIterable(iterable $iterable): bool
{
    return Str::startsWith('a', $iterable);
}

/** @phpstan-pure */
function convertsObject(Stringable $object): string
{
    return Str::lower($object);
}

/**
 * @phpstan-pure
 *
 * @param list<Stringable> $objects
 * @param string|list<string|Stringable> $stringOrObjects
 */
function convertsObjectsInArray(array $objects, string|array $stringOrObjects): bool
{
    return Str::startsWith('a', $objects)
        || Str::startsWith('a', $stringOrObjects);
}

/** @phpstan-pure */
function readsInternalEncoding(string $value, string|null $encoding, bool $ignoreCase): bool
{
    return Str::length($value) > 1
        || Str::length($value, $encoding) > 1
        || Str::substr($value, 0, 1, $encoding) === 'a'
        || Str::contains($value, 'a', true)
        || Str::contains($value, 'a', $ignoreCase)
        || Str::between($value, 'a', 'b') === '';
}

/** @phpstan-pure */
function callsOverriddenMethod(string $value): string
{
    return CustomStr::take($value, 1);
}

/**
 * @phpstan-pure
 *
 * @param array{string, string} $arguments
 */
function unpacksArguments(array $arguments): bool
{
    return Str::startsWith(...$arguments);
}

function discardsResult(string $value): void
{
    Str::lower($value);

    // These set preg_last_error().
    Str::isMatch('/a/', $value);
    Str::match('/a/', $value);
    Str::squish($value);
    Str::trim($value);
}
