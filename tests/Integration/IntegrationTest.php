<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPStan\Analyser\Analyser;
use PHPStan\Analyser\Error;
use PHPStan\File\FileHelper;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestConfig;
use Throwable;

use function count;
use function implode;
use function Orchestra\Testbench\laravel_version_compare;
use function sprintf;

class IntegrationTest extends PHPStanTestCase
{
    /** @return iterable<array{0: string, 1?: array<int, array<int, string>>}> */
    public static function dataIntegrationTests(): iterable
    {
        self::getContainer();

        if (laravel_version_compare('12.22.0', '>=')) {
            yield 'arr-predicate-callback' => [
                __DIR__ . '/data/arr-predicate-callback.php',
                [10 => ['Parameter #2 $callback of static method Illuminate\Support\Arr::every() expects callable(int, string): bool, Closure(string, int): bool given.']],
            ];

            if (laravel_version_compare('12.24.0', '>=') && laravel_version_compare('13.22.0', '<')) {
                yield 'arr-predicate-generator' => [
                    __DIR__ . '/data/arr-predicate-generator.php',
                    [11 => ['Parameter #1 $array of static method Illuminate\Support\Arr::some() expects array<int>, Generator<string, int, mixed, mixed> given.']],
                ];
            }
        }

        yield 'collection-multi-group-by' => [
            __DIR__ . '/data/collection-multi-group-by.php',
            [
                16 => ['Call to an undefined method Illuminate\Support\Collection<(int|string), Illuminate\Support\Collection<(int|string), mixed>>::load().'],
                17 => ['Call to an undefined method Illuminate\Support\Collection<(int|string), Illuminate\Database\Eloquent\Collection<(int|string), Illuminate\Database\Eloquent\Collection<int, App\User>>>::load().'],
            ],
        ];

        yield [__DIR__ . '/data/bug-2074.php'];

        yield 'bug-2228' => [
            __DIR__ . '/data/bug-2228.php',
            [
                25 => ['Function Bug2228\value() should return string but returns string|null.'],
                30 => ['Access to an undefined property Bug2228\Setting::$keyy.'],
                36 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<Bug2228\Setting>::where() expects array<int|model property of Bug2228\Setting, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of Bug2228\Setting, \'keyy\' given.'],
            ],
        ];

        yield [__DIR__ . '/data/bug-2426.php'];
        yield [__DIR__ . '/data/bug-2431.php'];
        yield 'bug-2516' => [__DIR__ . '/data/bug-2516.php'];

        yield 'bug-2545' => [
            __DIR__ . '/data/bug-2545.php',
            [
                7 => ['Class Bug2545\CalendarEvent implements unknown interface Bug2545\MissingInterface.'],
                11 => ['Access to an undefined property Bug2545\CalendarEvent::$id.'],
            ],
        ];

        yield 'bug-2582' => [__DIR__ . '/data/bug-2582.php'];

        yield 'bug-1744' => [
            __DIR__ . '/data/bug-1744.php',
            [
                13 => ['Property App\ModelWithDateColumnCasts::$created_at (Carbon\Carbon|string|null) does not accept array<string, string|null>.'],
            ],
        ];

        yield [__DIR__ . '/data/bug-final_model_query.php'];
        yield [__DIR__ . '/data/test-case-extension.php', [34 => ['Call to function method_exists() with $this(TestTestCase) and \'partialMock\' will always evaluate to true.']]];
        yield [__DIR__ . '/data/model-builder.php'];

        yield 'eloquent-builder-paginate' => [
            __DIR__ . '/data/eloquent-builder-paginate.php',
            [
                34 => ['Parameter #1 $perPage of method Illuminate\Database\Eloquent\Builder<App\User>::paginate() expects (Closure(int): (int|null))|int|null, Closure(string): 15 given.'],
                35 => ['Parameter #1 $perPage of method Illuminate\Database\Eloquent\Builder<App\User>::paginate() expects (Closure(int): (int|null))|int|null, Closure(int): \'15\' given.'],
            ],
        ];

        yield 'relation-cursor-paginate' => [__DIR__ . '/data/relation-cursor-paginate.php'];

        yield [__DIR__ . '/data/custom-builder-return-this.php'];
        yield 'framework-docblock-types' => [__DIR__ . '/data/framework-docblock-types.php'];

        if (laravel_version_compare('13.50.0', '>=')) {
            yield 'relation-with-default' => [__DIR__ . '/data/relation-with-default-l13-50.php'];
        }

        $groupRelation = laravel_version_compare('13.50.0', '>=')
            ? 'Illuminate\Database\Eloquent\Relations\BelongsTo<App\Group, App\User, App\Group|null>'
            : 'Illuminate\Database\Eloquent\Relations\BelongsTo<App\Group, App\User>';

        yield 'model-with-relations' => [
            __DIR__ . '/data/model-with-relations.php',
            [
                22 => ['Parameter #1 $relations of static method Illuminate\Database\Eloquent\Model::with() expects array<TRelation of int|string, array<mixed>|(Closure(relation-of<App\User, TRelation>): mixed)|string>|string, array{accounts: Closure(Illuminate\Database\Eloquent\Relations\BelongsTo): void, group: Closure(Illuminate\Database\Eloquent\Relations\HasMany): void} given.'],
                27 => ['Parameter #1 $relations of static method Illuminate\Database\Eloquent\Model::with() expects array<TRelation of int|string, array<mixed>|(Closure(relation-of<App\User, TRelation>): mixed)|string>|string, non-empty-array<string, Closure(Illuminate\Database\Eloquent\Relations\HasMany): void> given.'],
                28 => ['Parameter #1 $relations of static method Illuminate\Database\Eloquent\Model::with() expects array<TRelation of int|string, array<mixed>|(Closure(relation-of<App\User, TRelation>): mixed)|string>|string, array{accounts: Closure(Illuminate\Database\Eloquent\Relations\BelongsTo): void} given.'],
                29 => ['Parameter #1 $relations of static method Illuminate\Database\Eloquent\Model::with() expects array<TRelation of int|string, array<mixed>|(Closure(relation-of<App\User, TRelation>): mixed)|string>|string, array{accounts: Closure(int): void} given.'],
                30 => ['Relation \'missing\' is not found in App\User model.'],
                31 => ['Parameter #1 $relations of static method Illuminate\Database\Eloquent\Model::with() expects array<TRelation of int|string, array<mixed>|(Closure(relation-of<App\User, TRelation>): mixed)|string>|string, non-empty-array<string, Closure(Illuminate\Database\Eloquent\Relations\HasMany): void> given.'],
                34 => [sprintf('Parameter #1 $relation of function ModelWithRelationsIntegration\acceptsAccounts expects Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>, %s given.', $groupRelation)],
            ],
        ];

        yield 'dynamic-relations-disabled' => [
            __DIR__ . '/data/dynamic-relations-disabled.php',
            [
                9 => ['Call to an undefined method App\\User::dynamicPosts().'],
                10 => ['Access to an undefined property App\\User::$dynamicPosts.'],
                11 => ['Relation \'dynamicPosts\' is not found in App\\User model.'],
            ],
        ];

        yield 'eager-loading-callbacks' => [
            __DIR__ . '/data/eager-loading-callbacks.php',
            [
                32 => ['Parameter #1 $relations of method Illuminate\Database\Eloquent\Builder<App\User>::with() expects array<TEagerLoad of int|string, array<mixed>|(Closure(relation-of<App\User, TEagerLoad>): mixed)|string>|string, array{accounts: Closure(Illuminate\Database\Eloquent\Relations\BelongsTo): void} given.'],
                33 => ['Parameter #1 $relations of method Illuminate\Database\Eloquent\Builder<App\User>::withOnly() expects array<TRelation of int|string, array<mixed>|(Closure(relation-of<App\User, TRelation>): mixed)|string>|string, array{accounts: Closure(int): void} given.'],
                34 => ['Parameter #1 $relations of method Illuminate\Database\Eloquent\Model::load() expects array<TRelation of int|string, array<mixed>|(Closure(relation-of<App\User, TRelation>): mixed)|string>|string, array{accounts: Closure(Illuminate\Database\Eloquent\Relations\BelongsTo): void} given.'],
                35 => ['Parameter #1 $relations of method Illuminate\Database\Eloquent\Model::loadMissing() expects array<TRelation of int|string, array<mixed>|(Closure(relation-of<App\User, TRelation>): mixed)|string>|string, array{group: Closure(Illuminate\Database\Eloquent\Relations\HasMany): void} given.'],
                36 => ['Parameter #1 $relations of method Illuminate\Database\Eloquent\Collection<int,App\User>::load() expects array<TRelation of int|string, array<mixed>|(callable(relation-of<App\User, TRelation>): mixed)|string>|string, array{accounts: Closure(Illuminate\Database\Eloquent\Relations\BelongsTo): void} given.'],
                37 => ['Parameter #1 $relations of method Illuminate\Database\Eloquent\Collection<int,App\User>::loadMissing() expects array<TRelation of int|string, array<mixed>|(callable(relation-of<App\User, TRelation>): mixed)|string>|string, array{group: Closure(Illuminate\Database\Eloquent\Relations\HasMany): void} given.'],
                38 => ['Relation \'missing\' is not found in App\User model.'],
                39 => ['Parameter #2 $callback of method Illuminate\Database\Eloquent\Builder<App\User>::with() expects (Closure(Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>): mixed)|string|null, Closure(Illuminate\Database\Eloquent\Relations\BelongsTo): void given.'],
            ],
        ];

        yield 'eloquent-where' => [
            __DIR__ . '/data/eloquent-where.php',
            [
                44 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Query\Builder): Illuminate\Database\Query\Builder given.'],
                45 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::firstWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Query\Builder): Illuminate\Database\Query\Builder given.'],
                46 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::whereNot() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Query\Builder): Illuminate\Database\Query\Builder given.'],
                47 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhereNot() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Query\Builder): Illuminate\Database\Query\Builder given.'],
                49 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Eloquent\Builder): Illuminate\Database\Eloquent\Builder given.'],
                50 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::firstWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Eloquent\Builder): Illuminate\Database\Eloquent\Builder given.'],
                51 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::whereNot() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Eloquent\Builder): Illuminate\Database\Eloquent\Builder given.'],
                52 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhereNot() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Eloquent\Builder): Illuminate\Database\Eloquent\Builder given.'],
                53 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>|Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(int): void given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/relationship-query-callbacks.php',
            [
                69 => ['Parameter #3 $callback of static method Illuminate\Database\Eloquent\Builder<App\Comment>::whereHasMorph() expects (Closure(App\PostBuilder<App\Post>, string): mixed)|null, Closure(int): void given.'],
                70 => ['Parameter #3 $callback of static method Illuminate\Database\Eloquent\Builder<App\Comment>::whereHasMorph() expects (Closure(App\PostBuilder<App\Post>, string): mixed)|null, Closure(Illuminate\Database\Eloquent\Builder, int): void given.'],
                71 => ['Parameter #3 $callback of static method Illuminate\Database\Eloquent\Builder<App\Comment>::whereHasMorph() expects (Closure(Illuminate\Database\Eloquent\Builder<App\User>, string): mixed)|null, Closure(App\PostBuilder): void given.'],
                91 => ['Parameter #2 $callback of static method Illuminate\Database\Eloquent\Builder<App\User>::withWhereHas() expects (Closure(Illuminate\Database\Eloquent\Builder<App\Account>|Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>): mixed)|null, Closure(Illuminate\Database\Eloquent\Builder): void given.'],
                92 => ['Parameter #2 $callback of method Illuminate\Database\Eloquent\Builder<App\User>::withWhereHas() expects (Closure(Illuminate\Database\Eloquent\Builder<App\Account>|Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>): mixed)|null, Closure(Illuminate\Database\Eloquent\Relations\Relation): void given.'],
                126 => ['Parameter #2 $column of static method Illuminate\Database\Eloquent\Builder<App\User>::whereRelation() expects array<mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\Account>): mixed)|Illuminate\Contracts\Database\Query\Expression|string, Closure(App\PostBuilder): void given.'],
                127 => ['Parameter #3 $column of static method Illuminate\Database\Eloquent\Builder<App\Comment>::whereMorphRelation() expects array<mixed>|(Closure(App\PostBuilder<App\Post>): mixed)|Illuminate\Contracts\Database\Query\Expression|string, Closure(int): void given.'],
                128 => ['Parameter #3 $column of static method Illuminate\Database\Eloquent\Builder<App\Comment>::whereMorphRelation() expects array<mixed>|(Closure(App\PostBuilder<App\Post>): mixed)|Illuminate\Contracts\Database\Query\Expression|string, Closure(App\PostBuilder, string): void given.'],
                129 => ['Parameter #2 $column of static method Illuminate\Database\Eloquent\Builder<App\User>::withWhereRelation() expects array<mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\Account>|Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|string, Closure(Illuminate\Database\Eloquent\Builder): void given.'],
                130 => ['Parameter #2 $callback of method Illuminate\Database\Eloquent\Builder<App\User>::with() expects (Closure(Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>): mixed)|string|null, Closure(Illuminate\Database\Eloquent\Builder): void given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/model-properties.php',
            [
                32 => ['Property App\User::$unsigned_integer (int<0, max>) does not accept -5.'],
                33 => ['Property App\User::$unsigned_integer_method (int<0, max>) does not accept -5.'],
                100 => ['Property App\User::$decimal (float|int|numeric-string) does not accept \'foo\'.'],
                101 => ['Property App\User::$decimal (float|int|numeric-string) does not accept array{}.'],
                110 => ['Property App\User::$nullable_decimal (float|int|numeric-string|null) does not accept \'foo\'.'],
                111 => ['Property App\User::$nullable_decimal (float|int|numeric-string|null) does not accept array{}.'],
                118 => ['Property App\User::$enum_collection (iterable<App\Casts\BackedEnumeration>|null) does not accept array<int, App\Casts\BasicEnumeration>.'],
            ],
        ];

        yield [__DIR__ . '/data/model-factories.php'];
        yield [__DIR__ . '/data/blade-view.php'];

        yield [
            __DIR__ . '/data/view-string-content.php',
            [
                10 => ['Parameter $view of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                11 => ['Parameter $html of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                12 => ['Parameter $text of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                13 => ['Parameter $markdown of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                14 => [
                    'Parameter #1 $view of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.',
                    'Parameter #2 $html of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.',
                    'Parameter #3 $text of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.',
                    'Parameter #4 $markdown of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.',
                ],
                15 => ['Parameter $view of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                28 => [
                    'Parameter $html of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string|null given.',
                    'Parameter $markdown of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string|null given.',
                    'Parameter $text of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string|null given.',
                    'Parameter $view of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string|null given.',
                ],
                29 => ['Parameter $view of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                30 => ['Parameter $text of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/view-string-signatures.php',
            [
                17 => ['Parameter #1 $view of method Illuminate\Contracts\View\Factory::make() expects view-string, string given.'],
                23 => ['Parameter #2 $view of method Illuminate\Routing\Router::view() expects view-string, string given.'],
                29 => ['Parameter #1 $view of method Illuminate\Notifications\Messages\MailMessage::view() expects array<view-string>|view-string, string given.'],
                31 => ['Parameter #1 $view of method Illuminate\Notifications\Messages\MailMessage::markdown() expects view-string, string given.'],
                38 => ['Parameter #1 $value of method Illuminate\Testing\TestResponse<Illuminate\Http\Response>::assertViewIs() expects view-string, string given.'],
                52 => ['Parameter #1 $view of method ViewStringSignatures\UsesInteractsWithViews::view() expects view-string, string given.'],
                59 => ['Parameter #1 $view of static method Illuminate\View\Factory::make() expects view-string, string given.'],
                65 => ['Parameter #2 $view of static method Illuminate\Routing\Router::view() expects view-string, string given.'],
                71 => ['Parameter #1 $textView of method Illuminate\Notifications\Messages\MailMessage::text() expects view-string, string given.'],
                77 => ['Parameter #1 $textView of method Illuminate\Mail\Mailable::text() expects view-string, string given.'],
            ],
        ];

        yield [__DIR__ . '/data/helpers.php'];
        yield [__DIR__ . '/data/facades.php'];

        yield 'forwarded-instance-methods' => [
            __DIR__ . '/data/forwarded-instance-methods.php',
            [
                13 => ['Static call to instance method Illuminate\Foundation\Application::getCachedConfigPath().'],
                14 => ['Static call to instance method Illuminate\Session\Store::has().'],
            ],
        ];

        yield 'macro-staticness' => [
            __DIR__ . '/data/macro-staticness.php',
            [
                17 => ['Static call to instance method Illuminate\Http\Request::validate().'],
                18 => ['Static call to instance method Illuminate\Support\Collection<(int|string),mixed>::probeThisFirst().'],
            ],
        ];

        yield [
            __DIR__ . '/data/managers.php',
            [
                10 => ['Call to an undefined method Managers\DummyManagerReturnsContract::publicMethodNotInContract().'],
            ],
        ];

        yield [
            __DIR__ . '/data/model-property-builder.php',
            [
                15 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::firstWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                16 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::firstWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'id\'|\'unionNotExisting\' given.'],
                17 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                19 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                20 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                24 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): Illuminate\Database\Eloquent\Builder<App\User>)|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): void)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, string given.'],
                25 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>|Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                26 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>|Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                27 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>|Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{foo: \'foo\'} given.'],
                30 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::value() expects Illuminate\Contracts\Database\Query\Expression|model property of App\User, string given.'],
                35 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::first() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{\'foo\', \'bar\'} given.'],
                36 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::first() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                39 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'roles.foo\' given.'],
                44 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::createQuietly() expects array<model property of App\User, mixed>, array<string, string> given.'],
                50 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\Account>::where() expects array<int|model property of App\Account, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\Account, \'foo\' given.'],
                54 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\Account>::where() expects array<int|model property of App\Account, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\Account, \'foo\' given.'],
            ],
        ];

        yield 'find-sole-find-or' => [
            __DIR__ . '/data/model-property-find-sole-find-or.php',
            [
                6 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::findSole() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{\'foo\'} given.'],
                7 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::findSole() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                11 => ['Parameter #2 $columns of static method Illuminate\Database\Eloquent\Builder<App\User>::findSole() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{\'foo\'} given.'],
                12 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Builder<App\Account>::findSole() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\Account>|Illuminate\Contracts\Database\Query\Expression|model property of App\Account, array{\'foo\'} given.'],
                14 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::findOr() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|(Closure(): null)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{\'foo\'} given.'],
                15 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::findOr() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|(Closure(): null)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                20 => ['Parameter #2 $columns of static method Illuminate\Database\Eloquent\Builder<App\User>::findOr() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|(Closure(): null)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{\'foo\'} given.'],
                21 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Builder<App\Account>::findOr() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\Account>|(Closure(): null)|Illuminate\Contracts\Database\Query\Expression|model property of App\Account, array{\'foo\'} given.'],
            ],
        ];

        yield 'chunk-by-id' => [
            __DIR__ . '/data/model-property-chunk-by-id.php',
            [
                6 => ['Parameter #3 $column of method Illuminate\\Database\\Eloquent\\Builder<App\\User>::chunkById() expects model property of App\\User|null, string given.'],
                7 => ['Parameter #3 $column of method Illuminate\\Database\\Eloquent\\Builder<App\\User>::chunkByIdDesc() expects model property of App\\User|null, string given.'],
                8 => ['Parameter #3 $column of method Illuminate\\Database\\Eloquent\\Builder<App\\User>::eachById() expects model property of App\\User|null, string given.'],
                9 => ['Parameter #2 $column of method Illuminate\\Database\\Eloquent\\Builder<App\\User>::lazyById() expects model property of App\\User|null, string given.'],
                10 => ['Parameter #2 $column of method Illuminate\\Database\\Eloquent\\Builder<App\\User>::lazyByIdDesc() expects model property of App\\User|null, string given.'],
                11 => ['Parameter #3 $column of static method Illuminate\\Database\\Eloquent\\Builder<App\\User>::chunkById() expects model property of App\\User|null, string given.'],
                12 => ['Parameter #3 $column of method Illuminate\\Database\\Eloquent\\Builder<App\\Account>::chunkById() expects model property of App\\Account|null, string given.'],
                13 => ['Parameter #3 $column of method Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany<App\\Role,App\\User,Illuminate\\Database\\Eloquent\\Relations\\Pivot,string>::chunkById() expects model property of App\\Role|null, string given.'],
                14 => ['Parameter #3 $column of method Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany<App\\Role,App\\User,Illuminate\\Database\\Eloquent\\Relations\\Pivot,string>::eachById() expects model property of App\\Role|null, string given.'],
                15 => ['Parameter #2 $column of method Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany<App\\Role,App\\User,Illuminate\\Database\\Eloquent\\Relations\\Pivot,string>::lazyById() expects model property of App\\Role|null, string given.'],
                16 => ['Parameter #3 $column of method Illuminate\\Database\\Eloquent\\Relations\\HasOneOrManyThrough<App\\Transaction,App\\Account,App\\User,Illuminate\\Database\\Eloquent\\Collection<int, App\\Transaction>>::chunkById() expects model property of App\\Transaction|null, string given.'],
                17 => ['Parameter #3 $column of method Illuminate\\Database\\Eloquent\\Relations\\HasOneOrManyThrough<App\\Transaction,App\\Account,App\\User,Illuminate\\Database\\Eloquent\\Collection<int, App\\Transaction>>::eachById() expects model property of App\\Transaction|null, string given.'],
            ],
        ];

        yield 'touch' => [
            __DIR__ . '/data/model-property-touch.php',
            [
                8 => ['Parameter #1 $column of method Illuminate\\Database\\Eloquent\\Builder<App\\User>::touch() expects array<int, model property of App\\User>|model property of App\\User|null, string given.'],
                9 => ['Parameter #1 $column of method Illuminate\\Database\\Eloquent\\Builder<App\\User>::touch() expects array<int, model property of App\\User>|model property of App\\User|null, array<int, string> given.'],
            ],
        ];

        yield 'json-path' => [
            __DIR__ . '/data/model-property-json-path.php',
            [
                17 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo->theme\' given.'],
                18 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'users.foo->theme\' given.'],
                19 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::get() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{\'id\', \'foo->theme as theme\'} given.'],
                20 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::update() expects array<model property of App\User, mixed>, array<string, string> given.'],
                27 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::update() expects array<model property of App\User, mixed>, array<string, string> given.'],
            ],
        ];

        yield 'json-path-attributes' => [
            __DIR__ . '/data/model-property-json-path-attributes.php',
            [
                14 => ['Parameter #1 $key of method Illuminate\Database\Eloquent\Model::getAttribute() expects model property of App\User, string given.'],
                15 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isDirty() expects array<model property of App\User>|model property of App\User|null, string given.'],
                16 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isClean() expects array<model property of App\User>|model property of App\User|null, array<int, string> given.'],
                17 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::wasChanged() expects array<model property of App\User>|model property of App\User|null, string given.'],
            ],
        ];

        yield 'force-create-quietly' => [
            __DIR__ . '/data/model-property-force-create-quietly.php',
            [
                5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::forceCreateQuietly() expects array<model property of App\User, mixed>, array<string, string> given.'],
                9 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<App\User>::forceCreateQuietly() expects array<model property of App\User, mixed>, array<string, string> given.'],
            ],
        ];

        yield 'increment-or-create' => [
            __DIR__ . '/data/model-property-increment-or-create.php',
            [
                5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::incrementOrCreate() expects array<model property of App\User, mixed>, array<string, string> given.'],
                7 => ['Parameter #2 $column of method Illuminate\Database\Eloquent\Builder<App\User>::incrementOrCreate() expects model property of App\User, string given.'],
                9 => ['Parameter #5 $extra of method Illuminate\Database\Eloquent\Builder<App\User>::incrementOrCreate() expects array<model property of App\User, mixed>, array<string, string> given.'],
                12 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<App\User>::incrementOrCreate() expects array<model property of App\User, mixed>, array<string, string> given.'],
            ],
        ];

        // Laravel 13.35 declares incrementOrCreate() on the relations themselves, so the call no longer reaches the builder.
        if (laravel_version_compare('13.35.0', '<')) {
            yield 'increment-or-create-relation' => [
                __DIR__ . '/data/model-property-increment-or-create-relation.php',
                [
                    5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\Account>::incrementOrCreate() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                ],
            ];
        }

        yield 'upsert' => [
            __DIR__ . '/data/model-property-upsert.php',
            [
                6 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::upsert() expects array<int|model property of App\User, array<model property of App\User, mixed>|bool|float|int|object|string|null>, array<string, string> given.'],
                7 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::upsert() expects array<int|model property of App\User, array<model property of App\User, mixed>|bool|float|int|object|string|null>, array<int, array<string, string>> given.'],
                8 => ['Parameter #2 $uniqueBy of method Illuminate\Database\Eloquent\Builder<App\User>::upsert() expects array<int, model property of App\User>|model property of App\User, string given.'],
                9 => ['Parameter #2 $uniqueBy of method Illuminate\Database\Eloquent\Builder<App\User>::upsert() expects array<int, model property of App\User>|model property of App\User, array<int, string> given.'],
                10 => ['Parameter #3 $update of method Illuminate\Database\Eloquent\Builder<App\User>::upsert() expects array<int|model property of App\User, mixed>|null, array<string, Illuminate\Contracts\Database\Query\Expression> given.'],
                18 => ['Parameter #1 $values of static method Illuminate\Database\Eloquent\Builder<App\User>::upsert() expects array<int|model property of App\User, array<model property of App\User, mixed>|bool|float|int|object|string|null>, array<string, string> given.'],
                22 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::upsert() expects array<int|model property of App\Account, array<model property of App\Account, mixed>|bool|float|int|object|string|null>, array<string, string> given.'],
                23 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::upsert() expects array<int|model property of App\Account, array<model property of App\Account, mixed>|bool|float|int|object|string|null>, array<int, array<string, string>> given.'],
                24 => ['Parameter #2 $uniqueBy of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::upsert() expects array<int, model property of App\Account>|model property of App\Account, string given.'],
                36 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::upsert() expects array<int|model property of App\User, array<model property of App\User, mixed>|bool|float|int|object|string|null>, array<int, array<string, string>> given.'],
            ],
        ];

        yield 'with-attributes' => [
            __DIR__ . '/data/model-property-with-attributes.php',
            [
                6 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::withAttributes() expects array<model property of App\User, mixed>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array<string, string> given.'],
                7 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::withAttributes() expects array<model property of App\User, mixed>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, string given.'],
                14 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<App\User>::withAttributes() expects array<model property of App\User, mixed>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array<string, string> given.'],
                18 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\Account>::withAttributes() expects array<model property of App\Account, mixed>|Illuminate\Contracts\Database\Query\Expression|model property of App\Account, array<string, string> given.'],
                19 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\Account>::withAttributes() expects array<model property of App\Account, mixed>|Illuminate\Contracts\Database\Query\Expression|model property of App\Account, string given.'],
            ],
        ];

        if (laravel_version_compare('12.4.0', '>=')) {
            yield 'with-attributes-as-conditions' => [
                __DIR__ . '/data/model-property-with-attributes-l12-4.php',
                [
                    5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::withAttributes() expects array<model property of App\User, mixed>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array<string, string> given.'],
                    6 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::withAttributes() expects array<model property of App\User, mixed>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, string given.'],
                ],
            ];
        }

        if (laravel_version_compare('12.6.0', '>=')) {
            yield 'fill-and-insert' => [
                __DIR__ . '/data/model-property-fill-and-insert-l12-6.php',
                [
                    5 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::fillAndInsert() expects array<int, array<model property of App\User, mixed>>, array<int, array<string, string>> given.'],
                    6 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::fillAndInsertOrIgnore() expects array<int, array<model property of App\User, mixed>>, array<int, array<string, string>> given.'],
                    7 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::fillAndInsertGetId() expects array<model property of App\User, mixed>, array<string, string> given.'],
                    8 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::fillForInsert() expects array<int, array<model property of App\User, mixed>>, array<int, array<string, string>> given.'],
                    16 => ['Parameter #1 $values of static method Illuminate\Database\Eloquent\Builder<App\User>::fillAndInsert() expects array<int, array<model property of App\User, mixed>>, array<int, array<string, string>> given.'],
                    29 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::fillAndInsert() expects array<int, array<model property of App\User, mixed>>, array<int, array<string, string>> given.'],
                    34 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\Account>::fillAndInsert() expects array<int, array<model property of App\Account, mixed>>, array<int, array<string, string>> given.'],
                ],
            ];
        }

        if (laravel_version_compare('13.3.0', '>=')) {
            yield 'increment-each' => [
                __DIR__ . '/data/model-property-increment-each-l13-3.php',
                [
                    5 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::incrementEach() expects array<model property of App\User, float|int|numeric-string>, array{foo: 1} given.'],
                    7 => ['Parameter #2 $extra of method Illuminate\Database\Eloquent\Builder<App\User>::incrementEach() expects array<model property of App\User, mixed>, array<string, string> given.'],
                    10 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::decrementEach() expects array<model property of App\User, float|int|numeric-string>, array{foo: 1} given.'],
                    12 => ['Parameter #2 $extra of method Illuminate\Database\Eloquent\Builder<App\User>::decrementEach() expects array<model property of App\User, mixed>, array<string, string> given.'],
                    15 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\Account>::incrementEach() expects array<model property of App\Account, float|int|numeric-string>, array{foo: 1} given.'],
                    16 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\Account>::decrementEach() expects array<model property of App\Account, float|int|numeric-string>, array{foo: 1} given.'],
                ],
            ];
        }

        if (laravel_version_compare('13.35.0', '>=')) {
            yield 'relation-increment-or-create' => [
                __DIR__ . '/data/model-property-relation-increment-or-create-l13-35.php',
                [
                    5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::incrementOrCreate() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                    7 => ['Parameter #2 $column of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::incrementOrCreate() expects model property of App\Account, string given.'],
                    9 => ['Parameter #5 $extra of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::incrementOrCreate() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                    12 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Address,App\User,App\Address|null>::incrementOrCreate() expects array<model property of App\Address, mixed>, array<string, string> given.'],
                    13 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Address,App\User,Illuminate\Database\Eloquent\Collection<int, App\Address>>::incrementOrCreate() expects array<model property of App\Address, mixed>, array<string, string> given.'],
                    15 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::incrementOrCreate() expects array<model property of App\Role, mixed>, array<string, string> given.'],
                    17 => ['Parameter #2 $column of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::incrementOrCreate() expects model property of App\Role, string given.'],
                    18 => ['Parameter #5 $extra of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::incrementOrCreate() expects array<model property of App\Role, mixed>, array<string, string> given.'],
                ],
            ];
        }

        if (laravel_version_compare('13.37.0', '>=')) {
            yield 'relation-increment-or-create-through' => [
                __DIR__ . '/data/model-property-relation-increment-or-create-l13-37.php',
                [
                    5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::incrementOrCreate() expects array<model property of App\Transaction, mixed>, array<string, string> given.'],
                    7 => ['Parameter #2 $column of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Car,App\Mechanic,App\User,App\Car|null>::incrementOrCreate() expects model property of App\Car, string given.'],
                    8 => [
                        'Parameter #2 $column of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Car,App\Mechanic,App\User,App\Car|null>::incrementOrCreate() expects model property of App\Car, string given.',
                        'Parameter #5 $extra of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Car,App\Mechanic,App\User,App\Car|null>::incrementOrCreate() expects array<model property of App\Car, mixed>, array<string, string> given.',
                    ],
                ],
            ];
        }

        if (laravel_version_compare('13.33.0', '>=')) {
            yield 'belongs-to-many-create-quietly' => [
                __DIR__ . '/data/model-property-belongs-to-many-create-quietly-l13-33.php',
                [
                    4 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::createQuietly() expects array<model property of App\Role, mixed>, array<string, string> given.'],
                    5 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::createManyQuietly() expects iterable<array<model property of App\Role, mixed>>, array<int, array<string, string>> given.'],
                ],
            ];
        }

        if (laravel_version_compare('13.39.0', '>=')) {
            yield 'belongs-to-many-force-create' => [
                __DIR__ . '/data/model-property-belongs-to-many-force-create-l13-39.php',
                [
                    4 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\User,App\Role,Illuminate\Database\Eloquent\Relations\Pivot,string>::forceCreate() expects array<model property of App\User, mixed>, array<string, string> given.'],
                    5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\User,App\Role,Illuminate\Database\Eloquent\Relations\Pivot,string>::forceCreateQuietly() expects array<model property of App\User, mixed>, array<string, string> given.'],
                    6 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\User,App\Role,Illuminate\Database\Eloquent\Relations\Pivot,string>::restoreOrCreate() expects array<model property of App\User, mixed>, array<string, string> given.'],
                    7 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\User,App\Role,Illuminate\Database\Eloquent\Relations\Pivot,string>::restoreOrCreate() expects array<model property of App\User, mixed>|(Closure(): array<string, mixed>), array{foo: \'bar\'} given.'],
                    8 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\User,App\Role,Illuminate\Database\Eloquent\Relations\Pivot,string>::restoreOrCreate() expects array<model property of App\User, mixed>|(Closure(): array<string, mixed>), Closure(): array{foo: \'bar\'} given.'],
                    9 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\User,App\Role,Illuminate\Database\Eloquent\Relations\Pivot,string>::createOrRestore() expects array<model property of App\User, mixed>, array<string, string> given.'],
                    10 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\User,App\Role,Illuminate\Database\Eloquent\Relations\Pivot,string>::createOrRestore() expects array<model property of App\User, mixed>|(Closure(): array<string, mixed>), array{foo: \'bar\'} given.'],
                    11 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\User,App\Role,Illuminate\Database\Eloquent\Relations\Pivot,string>::createOrRestore() expects array<model property of App\User, mixed>|(Closure(): array<string, mixed>), Closure(): array{foo: \'bar\'} given.'],
                ],
            ];
        }

        yield 'has-through' => [
            __DIR__ . '/data/model-property-has-through.php',
            [
                4 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::firstOrNew() expects array<model property of App\Transaction, mixed>, array<string, string> given.'],
                5 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::firstOrNew() expects array<model property of App\Transaction, mixed>, array<string, string> given.'],
                6 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::firstOrCreate() expects array<model property of App\Transaction, mixed>, array<string, string> given.'],
                7 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::createOrFirst() expects array<model property of App\Transaction, mixed>, array<string, string> given.'],
                8 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::updateOrCreate() expects array<model property of App\Transaction, mixed>, array<string, string> given.'],
                9 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::updateOrCreate() expects array<model property of App\Transaction, mixed>, array<string, string> given.'],
                10 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::firstWhere() expects array<int|model property of App\Transaction, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\Transaction, \'foo\' given.'],
                11 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::first() expects array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\Transaction>, array{\'foo\'} given.'],
                12 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::firstOrFail() expects array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\Transaction>, array{\'foo\'} given.'],
                13 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::firstOr() expects array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\Transaction>|(Closure(): null), array{\'foo\'} given.'],
                14 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::findSole() expects array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\Transaction>, array{\'foo\'} given.'],
                15 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::findMany() expects array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\Transaction>, array{\'foo\'} given.'],
                16 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::findOr() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\Transaction>|(Closure(): null)|Illuminate\Contracts\Database\Query\Expression|model property of App\Transaction, array{\'foo\'} given.'],
                17 => ['Parameter #2 $column of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::lazyById() expects model property of App\Transaction|null, string given.'],
                18 => ['Parameter #2 $column of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::lazyByIdDesc() expects model property of App\Transaction|null, string given.'],
                19 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Car,App\Mechanic,App\User,App\Car|null>::first() expects array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\Car>, array{\'foo\'} given.'],
                20 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::makeMany() expects iterable<array<model property of App\Account, mixed>>, array<int, array<string, string>> given.'],
            ],
        ];

        if (laravel_version_compare('12.51.0', '>=')) {
            yield 'has-through-create-values' => [
                __DIR__ . '/data/model-property-has-through-create-values-l12-51.php',
                [
                    4 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::firstOrCreate() expects array<model property of App\Transaction, mixed>|(Closure(): array<string, mixed>), array{foo: \'bar\'} given.'],
                    5 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::firstOrCreate() expects array<model property of App\Transaction, mixed>|(Closure(): array<string, mixed>), Closure(): array{foo: \'bar\'} given.'],
                    6 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::createOrFirst() expects array<model property of App\Transaction, mixed>|(Closure(): array<string, mixed>), array{foo: \'bar\'} given.'],
                    7 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::createOrFirst() expects array<model property of App\Transaction, mixed>|(Closure(): array<string, mixed>), Closure(): array{foo: \'bar\'} given.'],
                ],
            ];
        }

        if (laravel_version_compare('13.35.0', '>=')) {
            yield 'has-through-find-or-new' => [
                __DIR__ . '/data/model-property-has-through-find-or-new-l13-35.php',
                [
                    4 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::findOrNew() expects array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\Transaction>, array{\'foo\'} given.'],
                ],
            ];
        }

        if (laravel_version_compare('13.39.0', '>=')) {
            yield 'relation-restore-or-create' => [
                __DIR__ . '/data/model-property-relation-restore-or-create-l13-39.php',
                [
                    4 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::restoreOrCreate() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                    5 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::restoreOrCreate() expects array<model property of App\Account, mixed>|(Closure(): array<string, mixed>), array{foo: \'bar\'} given.'],
                    6 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::restoreOrCreate() expects array<model property of App\Account, mixed>|(Closure(): array<string, mixed>), Closure(): array{foo: \'bar\'} given.'],
                    7 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::createOrRestore() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                    8 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::createOrRestore() expects array<model property of App\Account, mixed>|(Closure(): array<string, mixed>), array{foo: \'bar\'} given.'],
                    9 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::createOrRestore() expects array<model property of App\Account, mixed>|(Closure(): array<string, mixed>), Closure(): array{foo: \'bar\'} given.'],
                    10 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::restoreOrCreate() expects array<model property of App\Transaction, mixed>, array<string, string> given.'],
                    11 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::restoreOrCreate() expects array<model property of App\Transaction, mixed>|(Closure(): array<string, mixed>), array{foo: \'bar\'} given.'],
                    12 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::restoreOrCreate() expects array<model property of App\Transaction, mixed>|(Closure(): array<string, mixed>), Closure(): array{foo: \'bar\'} given.'],
                    13 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::createOrRestore() expects array<model property of App\Transaction, mixed>, array<string, string> given.'],
                    14 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::createOrRestore() expects array<model property of App\Transaction, mixed>|(Closure(): array<string, mixed>), array{foo: \'bar\'} given.'],
                    15 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::createOrRestore() expects array<model property of App\Transaction, mixed>|(Closure(): array<string, mixed>), Closure(): array{foo: \'bar\'} given.'],
                ],
            ];
        }

        yield 'model-save-options' => [
            __DIR__ . '/data/model-save-options.php',
            [
                5 => ['Parameter #1 $options of method Illuminate\Database\Eloquent\Model::save() expects array{touch?: bool|null}, array{touch: \'no\'} given.'],
            ],
        ];

        yield 'model-property-intersection-arrays' => [__DIR__ . '/data/model-property-intersection-arrays.php'];

        yield 'dirty' => [
            __DIR__ . '/data/model-property-dirty.php',
            [
                11 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isDirty() expects array<model property of App\User>|model property of App\User|null, string given.'],
                12 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isClean() expects array<model property of App\User>|model property of App\User|null, string given.'],
                13 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::wasChanged() expects array<model property of App\User>|model property of App\User|null, string given.'],
                14 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isDirty() expects array<model property of App\User>|model property of App\User|null, array<int, string> given.'],
                15 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isClean() expects array<model property of App\User>|model property of App\User|null, array<int, string> given.'],
                16 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::wasChanged() expects array<model property of App\User>|model property of App\User|null, array<int, string> given.'],
                46 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isDirty() expects array<model property of App\Account|model property of App\User>|model property of App\Account|model property of App\User|null, string given.'],
                54 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isDirty() expects array<model property of static(ModelPropertyDirty\DirtyOnModel)>|model property of static(ModelPropertyDirty\DirtyOnModel)|null, string given.'],
                55 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isClean() expects array<model property of static(ModelPropertyDirty\DirtyOnModel)>|model property of static(ModelPropertyDirty\DirtyOnModel)|null, string given.'],
                56 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::wasChanged() expects array<model property of static(ModelPropertyDirty\DirtyOnModel)>|model property of static(ModelPropertyDirty\DirtyOnModel)|null, string given.'],
                62 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isDirty() expects array<model property of Illuminate\Database\Eloquent\Model>|model property of Illuminate\Database\Eloquent\Model|null, string given.'],
                72 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isDirty() expects array<model property of TModel of Illuminate\Database\Eloquent\Model>|model property of TModel of Illuminate\Database\Eloquent\Model|null, string given.'],
                81 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isDirty() expects array<model property of static(ModelPropertyDirty\DirtyOnAbstractModel)>|model property of static(ModelPropertyDirty\DirtyOnAbstractModel)|null, string given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/model-property-model.php',
            [
                11 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::update() expects array<model property of static(ModelPropertyModel\ModelPropertyOnModel), mixed>, array<string, string> given.'],
                18 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::update() expects array<model property of App\Account|model property of App\User, mixed>, array<string, string> given.'],
                25 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::update() expects array<model property of App\Account|App\User, mixed>, array<string, string> given.'],
                49 => ['Parameter #1 $property of method ModelPropertyModel\ModelPropertyCustomMethods::foo() expects model property of App\User, string given.'],
                68 => ['Parameter #1 $property of method ModelPropertyModel\ModelPropertyCustomMethodsInNormalClass::foo() expects model property of App\User, string given.'],
                94 => ['Parameter #1 $userModelProperty of function ModelPropertyModel\acceptsUserProperty expects model property of App\User, model property of App\Account given.'],
                107 => ['Parameter #1 $accountModelProperty of function ModelPropertyModel\acceptsUserOrAccountProperty expects model property of App\Account|App\User, string given.'],
            ],
        ];

        yield 'fill' => [
            __DIR__ . '/data/model-property-fill.php',
            [
                10 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::fill() expects array<model property of App\User, mixed>, array<string, string> given.'],
                11 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::forceFill() expects array<model property of App\User, mixed>, array<string, string> given.'],
                29 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::fill() expects array<model property of static(ModelPropertyFill\FillOnModel), mixed>, array<string, string> given.'],
                30 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::forceFill() expects array<model property of static(ModelPropertyFill\FillOnModel), mixed>, array<string, string> given.'],
            ],
        ];

        yield 'update-variants' => [
            __DIR__ . '/data/model-property-update-variants.php',
            [
                11 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::updateOrFail() expects array<model property of App\User, mixed>, array<string, string> given.'],
                12 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::updateQuietly() expects array<model property of App\User, mixed>, array<string, string> given.'],
                35 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::updateOrFail() expects array<model property of static(ModelPropertyUpdateVariants\UpdateVariantsOnModel), mixed>, array<string, string> given.'],
                36 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::updateQuietly() expects array<model property of static(ModelPropertyUpdateVariants\UpdateVariantsOnModel), mixed>, array<string, string> given.'],
                41 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::updateOrFail() expects array<model property of App\Account|model property of App\User, mixed>, array<string, string> given.'],
                42 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::updateQuietly() expects array<model property of App\Account|model property of App\User, mixed>, array<string, string> given.'],
            ],
        ];

        yield 'getAttribute and setAttribute' => [
            __DIR__ . '/data/model-property-get-set-attribute.php',
            [
                10 => ['Parameter #1 $key of method Illuminate\Database\Eloquent\Model::getAttribute() expects model property of App\User, string given.'],
                11 => ['Parameter #1 $key of method Illuminate\Database\Eloquent\Model::setAttribute() expects model property of App\User, string given.'],
                31 => ['Parameter #1 $key of method Illuminate\Database\Eloquent\Model::getAttribute() expects model property of static(ModelPropertyGetSetAttribute\AttributesOnModel), string given.'],
                32 => ['Parameter #1 $key of method Illuminate\Database\Eloquent\Model::setAttribute() expects model property of static(ModelPropertyGetSetAttribute\AttributesOnModel), string given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/model-property-model-factory.php',
            [
                7 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Factories\Factory<App\User>::createOne() expects array<model property of App\User, mixed>|(callable(array<string, mixed>): array<string, mixed>), array{foo: \'bar\'} given.'],
                8 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Factories\Factory<App\User>::createQuietly() expects array<model property of App\User, mixed>|(callable(array<string, mixed>): array<string, mixed>), array{foo: \'bar\'} given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/model-property-relation.php',
            [
                4 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\Account>::where() expects array<int|model property of App\Account, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\Account, \'foo\' given.'],
                5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::create() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                6 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::firstOrNew() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                7 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::firstOrCreate() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                8 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::updateOrCreate() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                10 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\Post>::where() expects array<int|model property of App\Post, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\Post, \'foo\' given.'],
                12 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::createOrFirst() expects array<model property of App\Account, mixed>, array<string, string> given.'],
            ],
        ];

        yield 'belongs-to-many' => [
            __DIR__ . '/data/model-property-belongs-to-many.php',
            [
                4 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::findSole() expects array<int, \'*\'|model property of App\Role>, array{\'foo\'} given.'],
                5 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::findOr() expects \'*\'|array<int, \'*\'|model property of App\Role>|(Closure(): null)|model property of App\Role, array{\'foo\'} given.'],
                6 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::findOr() expects \'*\'|array<int, \'*\'|model property of App\Role>|(Closure(): null)|model property of App\Role, \'foo\' given.'],
                7 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::firstOr() expects (Closure(): null)|list<\'*\'|model property of App\Role>, array{\'foo\'} given.'],
                8 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::createMany() expects iterable<array<model property of App\Role, mixed>>, array<int, array<string, string>> given.'],
            ],
        ];

        yield 'relation-create-variants' => [
            __DIR__ . '/data/model-property-relation-create-variants.php',
            [
                4 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::createQuietly() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::forceCreate() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                6 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::forceCreateQuietly() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                7 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::createManyQuietly() expects iterable<array<model property of App\Account, mixed>>, array<int, array<string, string>> given.'],
            ],
        ];

        if (laravel_version_compare('12.8.0', '>=')) {
            yield 'relation-force-create-many' => [
                __DIR__ . '/data/model-property-force-create-many-l12-8.php',
                [
                    6 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::forceCreateMany() expects iterable<array<model property of App\Account, mixed>>, array<int, array<string, string>> given.'],
                    7 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::forceCreateManyQuietly() expects iterable<array<model property of App\Account, mixed>>, array<int, array<string, string>> given.'],
                    8 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Address,App\User,Illuminate\Database\Eloquent\Collection<int, App\Address>>::forceCreateMany() expects iterable<array<model property of App\Address, mixed>>, array<int, array<string, string>> given.'],
                    23 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::forceCreateMany() expects iterable<array<model property of App\Account, mixed>>, array<int, array<string, string>> given.'],
                ],
            ];
        }

        yield [
            __DIR__ . '/data/model-property-static-call.php',
            [
                10 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<App\User>::create() expects array<model property of App\User, mixed>, array<string, string> given.'],
                14 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<App\User>::create() expects array<model property of App\User, mixed>, array<string, string> given.'],
                26 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<ModelPropertyStaticCall\ModelPropertyStaticCallsInClass>::create() expects array<model property of ModelPropertyStaticCall\ModelPropertyStaticCallsInClass, mixed>, array<string, string> given.'],
                34 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<ModelPropertyStaticCall\ModelPropertyStaticCallsInClass>::create() expects array<model property of ModelPropertyStaticCall\ModelPropertyStaticCallsInClass, mixed>, array<string, string> given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/collection-of-type.php',
            [
                36 => ['Parameter #1 $accounts of method CollectionOfType\CollectionOfTypeTest::acceptsAccountCollection() expects App\AccountCollection<(int|string), App\Account>, Illuminate\Database\Eloquent\Collection<int, App\User> given.'],
                39 => ['Parameter #1 $users of method CollectionOfType\CollectionOfTypeTest::acceptsUserCollection() expects Illuminate\Database\Eloquent\Collection<(int|string), App\User>, App\AccountCollection<int, App\Account> given.'],
                69 => ['Parameter #1 $collection of method CollectionOfType\GenericTest::acceptsAccountCollection() expects App\AccountCollection<(int|string), App\Account>, Illuminate\Database\Eloquent\Collection<(int|string), App\User> given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/builder-of-type.php',
            [
                44 => ['Parameter #1 $accountQuery of method BuilderOfType\BuilderOfTypeTest::acceptsAccountBuilder() expects Illuminate\Database\Eloquent\Builder<App\Account>, Illuminate\Database\Eloquent\Builder<App\User> given.'],
                47 => ['Parameter #1 $userQuery of method BuilderOfType\BuilderOfTypeTest::acceptsUserBuilder() expects Illuminate\Database\Eloquent\Builder<App\User>, Illuminate\Database\Eloquent\Builder<App\Account> given.'],
                50 => ['Parameter #1 $userQuery of method BuilderOfType\BuilderOfTypeTest::acceptsUserBuilder() expects Illuminate\Database\Eloquent\Builder<App\User>, App\ChildTeamBuilder given.'],
                89 => ['Parameter #1 $builder of method BuilderOfType\GenericTest::acceptsAccountBuilder() expects Illuminate\Database\Eloquent\Builder<App\Account>, Illuminate\Database\Eloquent\Builder<App\User> given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/model-property-mutator-and-casting.php',
            [
                24 => ['Parameter #1 $lineOne of class ModelPropertyMutatorAndCasting\Address constructor expects string, mixed given.'],
                25 => ['Parameter #2 $lineTwo of class ModelPropertyMutatorAndCasting\Address constructor expects string, mixed given.'],
            ],
        ];
    }

    /**
     * @param array<int, array<int, string>>|null $expectedErrors
     *
     * @throws Throwable
     */
    #[DataProvider('dataIntegrationTests')]
    public function testIntegration(string $file, array|null $expectedErrors = null): void
    {
        $errors = $this->runAnalyse($file);

        if ($expectedErrors === null) {
            $this->assertNoErrors($errors);
        } else {
            if (count($expectedErrors) > 0) {
                $this->assertNotEmpty($errors);
            }

            $this->assertSameErrorMessages($file, $expectedErrors, $errors);
        }
    }

    public function testMultiGroupByRejectsEloquentMethods(): void
    {
        $errors = $this->runAnalyse(__DIR__ . '/data/collection-multi-group-by.php');

        self::assertCount(2, $errors);
        self::assertSame(16, $errors[0]->getLine());
        self::assertSame(17, $errors[1]->getLine());
        self::assertSame('method.notFound', $errors[0]->getIdentifier());
        self::assertSame('method.notFound', $errors[1]->getIdentifier());
    }

    /**
     * @see https://github.com/phpstan/phpstan-src/blob/c9772621c0bd6eab7e02fdaa03714bea239b372d/tests/PHPStan/Analyser/AnalyserIntegrationTest.php#L604-L622
     * @see https://github.com/phpstan/phpstan/discussions/6888#discussioncomment-2423613
     *
     * @param string[]|null $allAnalysedFiles
     *
     * @return Error[]
     *
     * @throws Throwable
     */
    private function runAnalyse(string $file, array|null $allAnalysedFiles = null): array
    {
        $file = $this->getFileHelper()->normalizePath($file);

        /** @var Analyser $analyser */
        $analyser = self::getContainer()->getByType(Analyser::class); // @phpstan-ignore-line

        /** @var FileHelper $fileHelper */
        $fileHelper = self::getContainer()->getByType(FileHelper::class);

        $errors = $analyser->analyse([$file], null, null, true, $allAnalysedFiles)->getErrors(); // @phpstan-ignore-line

        foreach ($errors as $error) {
            $this->assertSame($fileHelper->normalizePath($file), $error->getFilePath());
        }

        return $errors;
    }

    /**
     * @param array<int, array<int, string>> $expectedErrors
     * @param Error[]                        $errors
     */
    private function assertSameErrorMessages(string $file, array $expectedErrors, array $errors): void
    {
        foreach ($errors as $error) {
            $errorLine = $error->getLine() ?? 0;

            $this->assertArrayHasKey(
                $errorLine,
                $expectedErrors,
                sprintf('File %s has unexpected error "%s" at line %d.', $file, $error->getMessage(), $errorLine),
            );
            $this->assertContains(
                $error->getMessage(),
                $expectedErrors[$errorLine],
                sprintf("File %s has unexpected error \"%s\" at line %d.\n\nExpected \"%s\"", $file, $error->getMessage(), $errorLine, implode("\n\t", $expectedErrors[$errorLine])),
            );
        }
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [TestConfig::CHECK_MODEL_PROPERTIES];
    }
}
