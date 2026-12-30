<?php

declare(strict_types=1);

namespace Tests\Type;

use function is_string;
use function Orchestra\Testbench\laravel_version_compare;
use function strtr;

trait GathersRelationAsserts
{
    /** @return iterable<string, array<mixed>> */
    private static function gatherRelationAsserts(string $file): iterable
    {
        $asserts = self::gatherAssertTypes($file);

        if (laravel_version_compare('13.50.0', '<')) {
            yield from $asserts;

            return;
        }

        // PHPStan prints the default TResult even when the relation annotation omits it.
        foreach ($asserts as $key => $assert) {
            if ($assert[0] === 'type' && is_string($assert[2])) {
                $assert[2] = strtr($assert[2], [
                    'BelongsTo<App\Account, App\Account>' => 'BelongsTo<App\Account, App\Account, App\Account|null>',
                    'BelongsTo<App\Group, App\Account>' => 'BelongsTo<App\Group, App\Account, App\Group|null>',
                    'BelongsTo<App\Group, App\ChildUser>' => 'BelongsTo<App\Group, App\ChildUser, App\Group|null>',
                    'BelongsTo<App\Group, App\User>' => 'BelongsTo<App\Group, App\User, App\Group|null>',
                    'BelongsTo<App\Group, EagerLoadingCallbacks\ChildUser>' => 'BelongsTo<App\Group, EagerLoadingCallbacks\ChildUser, App\Group|null>',
                    'BelongsTo<App\Group, ModelWithRelations\ChildUser>' => 'BelongsTo<App\Group, ModelWithRelations\ChildUser, App\Group|null>',
                    'BelongsTo<App\User, $this(Bug2283\Comment)>' => 'BelongsTo<App\User, $this(Bug2283\Comment), App\User|null>',
                    'BelongsTo<App\User, App\Account>' => 'BelongsTo<App\User, App\Account, App\User|null>',
                    'BelongsTo<App\User, App\Post>' => 'BelongsTo<App\User, App\Post, App\User|null>',
                    'BelongsTo<App\User, App\User>' => 'BelongsTo<App\User, App\User, App\User|null>',
                    'HasOne<App\Address, App\ChildUser>' => 'HasOne<App\Address, App\ChildUser, App\Address|null>',
                    'HasOne<App\Address, App\User>' => 'HasOne<App\Address, App\User, App\Address|null>',
                    'HasOne<App\User, $this(ModelScope\Scopes)>' => 'HasOne<App\User, $this(ModelScope\Scopes), App\User|null>',
                    'HasOneThrough<App\Car, App\Mechanic, App\User>' => 'HasOneThrough<App\Car, App\Mechanic, App\User, App\Car|null>',
                    'HasOneThrough<App\Part, App\Mechanic, App\User>' => 'HasOneThrough<App\Part, App\Mechanic, App\User, App\Part|null>',
                    'MorphOne<App\Comment, App\Post>' => 'MorphOne<App\Comment, App\Post, App\Comment|null>',
                    'MorphOne<App\Image, App\Post>' => 'MorphOne<App\Image, App\Post, App\Image|null>',
                    'MorphTo<App\Account|App\User, RelationOfType\GenericParent<string>>' => 'MorphTo<App\Account|App\User, RelationOfType\GenericParent<string>, App\Account|App\User|null>',
                    'MorphTo<Illuminate\Database\Eloquent\Model, App\Address>' => 'MorphTo<Illuminate\Database\Eloquent\Model, App\Address, Illuminate\Database\Eloquent\Model|null>',
                    'MorphTo<Illuminate\Database\Eloquent\Model, App\Comment>' => 'MorphTo<Illuminate\Database\Eloquent\Model, App\Comment, Illuminate\Database\Eloquent\Model|null>',
                ]);
            }

            yield $key => $assert;
        }
    }
}
