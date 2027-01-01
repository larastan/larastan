# Features

All features that are specific to Laravel applications are listed here.

## Laravel 9 Attributes

In order for [Laravel 9 Attributes](https://laravel.com/docs/9.x/eloquent-mutators#accessors-and-mutators) to be recognized as model properties, they must be `protected` methods annotated with the `Attribute` Generic Types.

The first generic type is the getter return type, and the second is the setter argument type.

#### Examples

```php
<?php
/** @return Attribute<string[], string[]> */
protected function scopes(): Attribute
{
    return Attribute::make(
        get: fn (?string $value) => is_null($value) ? [] : explode(' ', $value),
        set: function(array $value) {
            $set = array_unique($value);
            sort($set);
            return ['scopes' => implode(' ', $set)];
        }
    );
}
```

```php
<?php
/** @return Attribute<bool, never> */
protected function isTrue(): Attribute
{
    return Attribute::make(
        get: fn (?string $value): bool => $value === null,
    );
}
```

## Model serialization

Given a `posts` table with an integer `id`, string `title`, and nullable `published_at`:

```php
class Post extends Model
{
    protected $casts = ['published_at' => 'datetime'];
}

$post = new Post();

// Both infer array{id?: int, title?: string, published_at?: string|null, ...<string, mixed>}
$post->toArray();
$post->attributesToArray();
```

## Arr::get() and Arr::pull()

`Arr::get()` and `Arr::pull()` return the type stored under the given key, including keys in "dot" notation. When the key may be missing, the default value's type is added. `Arr::pull()` also removes the key from the array it was passed, unless the key uses "dot" notation and the array may lack that exact key.

```php
/** @param array{name: string, email?: string, address: array{city: string}} $user */
function example(array $user): void
{
    Arr::get($user, 'name');         // string
    Arr::get($user, 'email', '');    // string
    Arr::get($user, 'address.city'); // string

    Arr::pull($user, 'name');        // string
    $user;                           // array{email?: string, address: array{city: string}}
}
```

## Pure Str methods

These `Str` methods can be called from `@phpstan-pure` functions: `after()`, `before()`, `contains()`, `endsWith()`, `isMatch()`, `length()`, `lower()`, `match()`, `squish()`, `startsWith()`, `substr()`, `take()`, `trim()`, and `upper()`.

```php
/** @phpstan-pure */
function isAdminRoute(string $name): bool
{
    return Str::startsWith($name, 'admin.');
}
```

A call on a separate line is reported as having no effect, except for `isMatch()`, `match()`, `squish()`, and `trim()`, which set `preg_last_error()`.

These calls are still possibly impure:

- `length()` without an encoding, `substr()` with a `null` encoding, and `contains()` with `$ignoreCase`, which depend on `mb_internal_encoding()`. Use `Str::length($value, 'UTF-8')` instead.
- Calls with an argument that is or may contain an object: iterating a generator consumes it, and converting an object to a string calls `__toString()`.
- Calls on a subclass of `Str`, calls that unpack their arguments, and first-class callables such as `Str::lower(...)`.

## Custom Model Builders

Custom builders offer a better static analysis experience than using model scopes, and they help slim down the model class.

Here's an example of how to create a custom builder class:

```php
<?php

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\Model;

/** @extends Builder<User> */
class UserBuilder extends Builder
{
    /** @return $this */
    public function active(): static
    {
        $this->where('active', true);

        return $this;
    }
}

class User extends Model
{
    /** @use HasBuilder<UserBuilder> */
    use HasBuilder;

    protected static string $builder = UserBuilder::class;
}

// Usage
$users = User::query()
        ->active()
        ->get();
```

The builder class can also be set with the `#[UseEloquentBuilder]` attribute. On Laravel 13.31 and later
it is also read from the model's traits and from parent models and their traits, the nearest one first.
When the model overrides `newEloquentBuilder()`, the return type of that method is used instead.

> [!NOTE]
> The `HasBuilder` trait was introduced in Laravel 11, if you are using an older version of Laravel you can use the following:
>
> ```php
> <?php
> class User extends Model
> {
>    public static function query(): UserBuilder
>    {
>        return parent::query();
>    }
>
>    /** @param  \Illuminate\Database\Query\Builder  $query */
>    public function newEloquentBuilder($query): UserBuilder
>    {
>        return new UserBuilder($query);
>    }
> }
> ```

## Model Factories

Because the `Factory` class is generic, you need to specify the template type in your model factories.
And while Laravel has magic to automatically associate a factory with a model, you'll have a much better static analysis experience if you specify the factory class in the model.

So for example, here's how the classes can look:

```php
<?php

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;
}

class User extends Model
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected static string $factory = UserFactory::class;
}
```

> [!NOTE]
> The `HasFactory` generics was introduced in Laravel 11, if you are using an older version of Laravel you can use the following:
>
> ```php
> <?php
> class User extends Model
> {
>    /**
>     * @param  (callable(array<string, mixed>, static|null): array<string, mixed>)|array<string, mixed>|int|null  $count
>     * @param  (callable(array<string, mixed>, static|null): array<string, mixed>)|array<string, mixed>  $state
>     */
>    public static function factory($count = null, $state = []): UserFactory
>    {
>        return parent::factory();
>    }
>
>    protected static function newFactory(): UserFactory
>    {
>        return UserFactory::new();
>    }
> }
> ```

## Custom Model Collections

Custom collections can be created to extend the functionality of the default collection class.

So for example, here's how the classes can look:

```php
<?php

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;

/** @extends Collection<array-key, User> */
final class UserCollection extends Collection
{
}

class User extends Model
{
    /** @use HasCollection<UserCollection> */
    use HasCollection;

    protected static string $collectionClass = UserCollection::class;
}
```

Or if the collection is used for multiple models then you need to create a generic collection class
and then specify the template type in the model.

```php
<?php

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;

/**
 * @template TKey of array-key
 * @template TModel of \Illuminate\Database\Eloquent\Model
 * @extends Collection<TKey, TModel>
 */
class GeneralCollection extends Collection
{
}

class User extends Model
{
    /** @use HasCollection<GeneralCollection<int, static>> */
    use HasCollection;

    protected static string $collectionClass = GeneralCollection::class;
}
```

The collection class can also be set with the `#[CollectedBy]` attribute. As in Laravel, the
attribute has no effect when the model overrides `newCollection()`, and on Laravel 13.4 and later
it is also read from parent models, the nearest one first.

> [!NOTE]
> The `HasCollection` trait was introduced in Laravel 11, if you are using an older version of Laravel you can use the `newCollection` method to override the collection class:
>
> ```php
> <?php
> class User extends Model
> {
>     /**
>      * Create a new Eloquent Collection instance.
>      *
>      * @param  array<array-key, \Illuminate\Database\Eloquent\Model>  $models
>      * @return GeneralCollection<int, static>
>      */
>     public function newCollection(array $models = []): GeneralCollection
>     {
>         return new GeneralCollection($models);
>     }
> }
> ```

`getCollection()` on length-aware, simple, and cursor paginators resolves to the model's
custom collection. Non-model items resolve to a Support collection. `setCollection()` updates
the paginator's inferred key and value types.

This inference follows the item type: manually supplying a Support collection of models still
infers the model's Eloquent collection. It does not track changes to the collection class separately
from the item type.

## Multi-level collection grouping

For a fixed list of grouping selectors, Larastan infers the nested collection
levels and retains the original item type.

```php
/** @var \Illuminate\Support\Collection<int, array{region: string, city: string}> $rows */
$groups = $rows->groupBy(['region', 'city']);
// Collection<array-key, Collection<array-key, Collection<int, array{region: string, city: string}>>>
```

The `preserveKeys` argument controls the innermost keys. For Eloquent collections,
the two innermost levels retain the receiver's class; remaining levels use Support
collections. A selector list not known at analysis time receives a less precise type.

## Model Properties

Larastan will automatically scan your application's migrations in order to infer the database schema and therefore it is able to infer the existence of magic properties on Eloquent model classes.

Various parameters can be set to [configure this behavior](custom-config-parameters.md#databasemigrationspath).

String literals passed to `DB::statement()` and `DB::unprepared()` are read with the same SQL parsers used for schema dumps. `CREATE TABLE` statements those parsers understand are added to the schema. A table the schema builder already recorded is left as-is. Other SQL is left unchanged.

```php
DB::statement('CREATE TABLE `reports` (`id` int unsigned NOT NULL, `title` varchar(255) NULL)');
DB::connection('mysql')->unprepared('CREATE TABLE `logs` (`id` int NOT NULL)');
```

Only string literals are read. A variable or other expression is skipped, and a string the active parser cannot read does not change the schema.

The result cache reanalyses files using a model when its table changes in a schema dump or when migration statements affecting it change or move. This includes new directories matching `databaseMigrationsPath` or `squashedMigrationsPath` globs. The order of statements matters even within a migration: `foreignIdFor()` infers a column's type from the referenced table as it exists at that point.

Comments, formatting, `down()` methods and standalone index changes do not trigger reanalysis. Statements that name a table with a class constant and class constant declarations in migration files count for every table.

The property types also describe the values that `pluck()`, `value()`, `valueOrFail()` and `soleValue()` read from a column, whether they are called on a builder, statically on the model or on a relation. Eloquent applies the model's casts and accessors to these values.

```php
User::query()->pluck('email');       // Collection<int, string>
User::query()->pluck('email', 'id'); // Collection<array-key, string>
User::value('email');                // string|null
$user->posts()->soleValue('title');  // string
```

The column must be a literal name of a model property. Qualified names like `users.email`, aliases and raw expressions keep the previous `mixed` types. A method that a custom builder overrides keeps the return type it declares. The keys of `pluck()` stay `array-key` when a key column is given, because Eloquent does not cast them.

## Environment file

Larastan boots your application and resolves services from its container, so the types of a file can depend on the environment file the application loads, for example when `APP_KEY` decides which services are registered. When that file (`$app->environmentFilePath()`) is created, changed or deleted, the result cache analyses the files again.

## Model Relationships

In order for Larastan to recognize Model relationships you are required to document the generic types of the relation class:

```php
/** @return BelongsTo<User, $this> */
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}

/** @return HasMany<Post, $this> */
public function posts(): HasMany
{
    return $this->hasMany(Post::class);
}
```

Relationship query callbacks infer the related model's builder, including custom builders:

```php
User::whereHas('posts.comments', function (Builder $query) {
    // $query: Builder<Comment>
});

Post::whereRelation('user', function (Builder $query) {
    // $query: UserBuilder (from the custom builder example above)
});

Comment::whereHasMorph('commentable', [Post::class, User::class], function (Builder $query, $type) {
    // $query: Builder<Post>|UserBuilder
    // $type: string
});

User::withWhereHas('posts', function (Builder|Relation $query) {
    // $query: Builder<Post>|HasMany<Post, User>
});

User::query()->with('posts', function (Relation $query) {
    // $query: HasMany<Post, User>
});
```

Callbacks in relationship arrays passed to the eager-loading methods infer the
relationship type from the array keys:

```php
User::with(['posts' => function ($query) {
    // $query: HasMany<Post, User>
}]);

$user->load(['posts' => function ($query) {
    // $query: HasMany<Post, User>
}]);
```

This applies to `Model::with()`, `Builder::with()`, `Builder::withOnly()`,
`Model::load()`, `Model::loadMissing()`, `Collection::load()` and
`Collection::loadMissing()`, including calls forwarded to the builder from a model
or a relation.

With multiple relationship keys, each callback receives the relationship type of its
own key, and an explicitly typed callback must match that relationship. A key that
may be one of several constant names gives its callback a union of their
relationship types. Dynamic string keys fall back to `Relation<*, *, *>`; a callback
typed as a narrower subclass requires a resolvable constant key, and is also
rejected when another key in the same array is dynamic.

This uses [`relation-of<Model, Relationship>`](custom-types.md#relation-of). Other
relationship-array methods, such as `withCount()`, `loadCount()` and `loadMorph()`,
do not use this inference.

A relationship without the generic annotations above only exposes the `Model` bound, so a
dotted path cannot be walked past it. The callback then receives `Builder<Model>` and is not
checked against any particular model, rather than being checked against the declaring one.

Relations registered with `Model::resolveRelationUsing()` are recognized when the
[`resolveDynamicRelations`](custom-config-parameters.md#resolvedynamicrelations) option is enabled.

## Bootstrap Error Reporting (since 3.9.0)

Larastan boots your Laravel application during analysis. If that bootstrap fails, Larastan can print a
 beautifully styled error report with a clear title, useful tips to resolve the issue and a stack trace. Depending on if the error is coming from the framework itself or from user code, it provides different tips and messages. The output respects `--ansi`
and `--no-ansi` flags.

![Screenshot of a failed PHPStan analysis showcasing the custom styled error.](/docs/framework-bootstrap-error.png)
