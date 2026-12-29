<?php

declare(strict_types=1);

namespace Tests\Integration;

use function array_merge;

final class DynamicRelationsIntegrationTest extends IntegrationTest
{
    /** @return iterable<mixed> */
    public static function dataIntegrationTests(): iterable
    {
        yield [
            __DIR__ . '/data/dynamic-relations.php',
            [
                31 => ['Call to an undefined method App\Team::dynamicPosts().'],
                32 => ['Access to an undefined property App\Team::$dynamicPosts.'],
                33 => ['Relation \'dynamicPosts\' is not found in App\Team model.'],
                34 => ['Call to an undefined method App\User::dynamicChildOnly().'],
                35 => ['Parameter #1 $relations of static method Illuminate\Database\Eloquent\Model::with() expects array<TRelation of int|string, array<mixed>|(Closure(relation-of<App\User, TRelation>): mixed)|string>|string, array{dynamicPosts: Closure(Illuminate\Database\Eloquent\Relations\BelongsTo): void} given.'],
            ],
        ];
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return array_merge(parent::getAdditionalConfigFiles(), [__DIR__ . '/../Type/data/config-dynamic-relations.neon']);
    }
}
