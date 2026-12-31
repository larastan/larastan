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

## FormRequest Type Inference

Set `checkFormRequestTypes` to infer types from a FormRequest's `rules()`
method. It is disabled by default:

```neon
parameters:
    checkFormRequestTypes: true
```

The same flag also enables [FormRequest diagnostics](rules.md#formrequest-diagnostics)
for unknown validated keys, premature validated-data access, and simple
validation-rule pairs.

When the file declaring a request's `rules()` method changes, the result cache analyses the files using the request again.

After validation succeeds, Larastan uses `rules()` as the source of truth for:

- magic properties such as `$request->name`;
- the input accessors `all()`, `input()`, `only()`, `except()`, `has()`,
  `exists()`, `missing()`, `integer()`, `float()`, `boolean()`, `enum()`,
  `enums()`, `array()`, and `collect()`;
- the full array and exact keyed values returned by `validated()`; and
- the generic `ValidatedInput` or selected array returned by `safe()`, together
  with the same accessors on the `ValidatedInput`.

For example, these rules:

```php
public function rules(): array
{
    return [
        'name' => ['required', 'string'],
        'age' => ['sometimes', 'integer'],
    ];
}
```

produce the following types:

```php
$request->name;                    // non-empty-string
$request->age;                     // float|int|numeric-string|null
$request->input('age');            // float|int|numeric-string|null
$request->integer('age');          // int
$request->validated();             // array{name: non-empty-string, age?: float|int|numeric-string}
$request->validated('age');        // float|int|numeric-string|null
$request->safe();                  // ValidatedInput<array{name: non-empty-string, age?: float|int|numeric-string}>
$request->safe(['name']);          // array{name: non-empty-string}
$request->safe()->input('name');   // non-empty-string
```

Magic properties describe the original request input after validation.
Validation does not cast values, so rules such as `integer` retain the incoming
HTTP representations accepted by Laravel. `required` refines string values to
`non-empty-string`, including when a bound such as `max:` comes from dynamic
configuration. `present` alone does not exclude empty strings. Optional magic
properties include `null`, while optional validated values use optional array keys. Raw nested
arrays keep unvalidated keys unless an allowed-key rule seals them.
`validated()` and `safe()` use Laravel's default behavior of pruning
unvalidated nested keys for bare `array` and `list` rules. Allowed-key rules such
as `array:name,email` and `Rule::array(['name', 'email'])` retain submitted allowed
keys, including keys without child rules. Adding a separate bare `array` or
`list` rule restores pruning. Allowed keys remain optional unless another rule
requires them. With `required|array` on `items` and `required|string` on
`items.*`, the validated `items` key is required and its array is non-empty.
When exclusion removes every child rule, Laravel can retain the
remaining parent input, so the inferred shape stays open.

The loose `integer` rule accepts integer-valued JSON floats without converting
them. Laravel also accepts `true`, which Larastan deliberately omits from integer
inference for usability. Known `min`, `max`, `between`, `size`, `gt`, `gte`,
`lt`, and `lte` bounds on numeric rules refine the integer branch:
`integer|min:1|max:50` infers `float|int<1, 50>|numeric-string`. Without an
`integer` rule, `gt` and `lt` keep the boundary value itself, because a
non-integer value beyond it still truncates to it. Strict integer rules retain `int` precision. Numeric
alternatives in `in:` rules retain `numeric-string` on Laravel versions that
use loose comparison, and literal string types where comparison is strict.

Integer and numeric validation rules, including numeric rule builders and related
rules such as `digits` and `decimal`, infer ordinary unions. PHPStan checks every
member of these unions when passing a value to a typed parameter; narrow or
convert the value when the parameter accepts only one numeric representation.

`date` and `date_format` infer `float|int|string` without inspecting the format,
because Laravel also accepts numbers such as `20200101` or a timestamp. Date rule
builders infer the same type. `DateTimeInterface` objects, which the `date` rule
accepts but a request does not carry, are left out. `required` narrows the
strings to `non-empty-string`; optional or nullable properties include `null`.

The inferred types assume Laravel's default `ConvertEmptyStringsToNull`
middleware: an optional field is `null` when submitted empty, never `''`.

Larastan only narrows magic properties after successful validation. They remain
`mixed` during request setup, preparation, authorization, validator
construction, validation callbacks, and failed-validation handling. This also
applies inside helpers called through `$this->method()` from those hooks,
even indirectly. For example, if `authorize()` calls `$this->getEntity()`,
`getEntity()` cannot assume that input has passed validation, even if a
controller also calls it. Larastan follows named calls, first-class callables,
and array callbacks such as `[$this, 'checkInput']` on `$this` or a directly
assigned alias, not dynamic method names. A constant property name such as
`$this->{'name'}` follows the same rules as `$this->name`.

Reads in `passedValidation()`, methods only used after validation, and external
consumers use the inferred type. Native properties and explicit `@property`,
`@property-read`, or `@property-write` declarations always take precedence.
Aliases of `$this` within the lifecycle methods follow the same rules.

Larastan only refines `validated()` and `safe()` when the call resolves to
Laravel's original FormRequest method. Application overrides keep their
declared return type. `validated()` supports exact integer or string keys,
including dotted strings, together with default values. `safe()` supports no
argument, explicit `null`, or an exact array of string keys, including dotted
strings. Without a declared `rules()` method, `safe()` retains known string
selectors with `mixed` values, as it does when inference is disabled. Otherwise,
dynamic or unsupported key expressions keep Laravel's existing broad return
type. Other methods, properties, and array offsets on the returned
`ValidatedInput` are not refined.

The input accessors follow the same rules as magic properties on the request
and as `validated()` on a `ValidatedInput`. Keyed accessors support exact keys,
including dotted strings, plus default values; `only()`, `except()`, and
`has()` accept an exact array of keys or variadic strings. `all()` and
`input()` without a key return the whole array. `except()` removes top-level
keys only. `integer()` and `float()` apply their casts, so
`integer|between:1,5` infers `int<1, 5>` from `integer()` and an absent
optional field contributes the cast default. `boolean()` follows
`filter_var()`: a field with an unconditional `accepted` rule infers `true`,
`declined` infers `false`, and `boolean` stays `bool`. `enum()` and `enums()`
resolve the cases whose backing values the rules admit, falling back to the
default for unfilled or unmatched values. Because uploaded files are not part of
`input()`, fields that may hold an uploaded file keep Laravel's declared
return type on the single-value accessors of the request; `all()`, `only()`,
and `except()` include them. `string()`, `date()`, `clamp()`, and the other
accessors keep their declared types. As with magic properties, these calls
stay unrefined on `$this` before validation runs.

A Closure default contributes its return type; other known defaults retain
their own types. Defaults typed only as `callable` or `object` stay `mixed`,
since they may be a Closure.
Root wildcard rules also keep inference broad because they can affect every
field, including otherwise exact entries.

### Rules and fallbacks

Larastan analyses conventional `rules()` methods that it can resolve statically.
Exact returned arrays, local variables, constant top-level spreads, and exact
PHPDoc array shapes can contribute rules. When there are multiple supported
return paths, only fields present on every path are inferred. Fields that depend
on dynamic rule assembly, loops, unresolvable helper results,
`parent::rules()` composition, or unsupported rules stay `mixed` or keep
Laravel's existing broad type. Other exact entries can still be inferred when
dynamic entries cannot overwrite them. Validated shapes remain unsealed when
additional dynamic or branch-specific keys may be returned. These fallbacks do
not produce a diagnostic.

Inline rule lists can retain known rule names when concatenation or interpolation
makes only their parameters dynamic. For example, `['required', 'string',
'max:' . config('limits.title')]` still infers `non-empty-string`. Unknown
parameters do not provide bounds, allowed values, or allowed keys, but the rule's
type, nullability, presence, and exclusion behavior still apply. This requires
unkeyed array entries without unpacking; prefixes hidden in variables or helper
results and unresolved pipe-delimited rule strings keep the existing fallback.

An unresolved rule source can also exclude a field through an ancestor rule.
Affected descendants stay broad even when their own rule keys are exact.

Optional entries in a PHPDoc rule list keep the affected field broad: optional
modifiers can permit null, omit the field, or exclude its entire subtree.

Integer-backed enum rules infer backing integer values and `numeric-string`;
they do not guarantee canonical decimal strings. Enum inference follows the
feature's practical HTTP scalar approximation and does not enumerate every
boolean, float, or enum-object representation accepted by weak enum conversion.

`Rule::anyOf()` can accept associative arrays even when its alternatives name
only scalar rules. Its inferred type includes that array possibility. An outer
scalar rule still constrains the result. Numeric enum and AnyOf unions are
benevolent where possible, preserving ordinary scalar calls under PHPStan's
default settings. `checkBenevolentUnionTypes` enables stricter argument checking
for these unions.

This feature does not support:

- custom `validator()`, `getValidatorInstance()`,
  `createDefaultValidator()`, or `validationRules()` pipelines;
- rules added or replaced in `withValidator()` or another validator hook;
- values changed through `merge()`, `replace()`, direct input mutation, or
  `passedValidation()`;
- route parameters that contradict an optional rule-derived property type; or
- applications that globally enable Laravel's
  `includeUnvalidatedArrayKeys()` behavior.

`exists` and other database-membership rules are type-neutral because Laravel
does not cast the submitted value. Other rules must establish its type.
Larastan models ordinary HTTP request values, so string-like input types do not
include arbitrary `Stringable` objects injected by application code.

See [`composer.json`](../composer.json) for the supported dependency versions.
CI coverage is defined in the [GitHub Actions workflows](../.github/workflows/),
including the [test matrix](../.github/workflows/tests.yml) and the
[end-to-end projects](../.github/workflows/e2e-tests.yml).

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
