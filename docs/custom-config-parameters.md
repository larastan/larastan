# Custom config parameters

All custom config parameters that are defined by Larastan are listed here.

## `noUnnecessaryCollectionCall`, `noUnnecessaryCollectionCallOnly`, `noUnnecessaryCollectionCallExcept`

These parameters are related to the `NoUnnecessaryCollectionCall` rule. You can find the details about these parameters and the rule [here](rules.md#NoUnnecessaryCollectionCall).

## `databaseMigrationsPath`

By default, the default Laravel database migration path (`database/migrations`) is used to scan migration files to understand the table structure and model properties. If you have database migrations in other place than the default, you can use this config parameter to tell Larastan where the database migrations are stored.

You can give absolute paths, or paths relative to the PHPStan config file.

### Example
```neon
parameters:
    databaseMigrationsPath:
        - app/Domain/DomainA/migrations
        - app/Domain/DomainB/migrations
        - modules/*/migrations
```

**Note:** If your migrations are using `if` statements to conditionally alter database structure (ex: create table only if it's not there, add column only if table exists and column does not etc...) Larastan will assume those if statements evaluate to true and will consider everything from the `if` body. The same goes for the callbacks of `Schema::whenTableHasColumn()`, `whenTableDoesntHaveColumn()`, `whenTableHasIndex()` and `whenTableDoesntHaveIndex()`.

**Note:** Literal `DB::statement()` and `DB::unprepared()` calls are parsed with the same SQL parsers as schema dumps. See [Model Properties](features.md#model-properties).

## `disableMigrationScan`
**default**: `false`

You can disable use this config to disable migration scanning.

### Example
```neon
parameters:
    disableMigrationScan: true
```

## `enableMigrationCache`
**default**: `true`

Larastan caches parsed migrations and schema dumps between runs to speed up model property inference.
Cache files are stored in PHPStan's temp directory and invalidated when migration or schema files change
(based on file paths and modification times).

Set this to `false` if you want to always re-scan migrations or if your temp directory is read-only.

### Example
```neon
parameters:
    enableMigrationCache: false
```

## `squashedMigrationsPath`

By default, Larastan will check `database/schema` directory to find schema dumps. If you have them in other locations or if you have multiple folders, you can use this config option to add them.

### Example
```neon
parameters:
    squashedMigrationsPath:
        - app/Domain/DomainA/schema
        - app/Domain/DomainB/schema
        - modules/*/schema
```

### PostgreSQL

The default package used to parse the schema dumps, [iamcal/sql-parser](https://github.com/iamcal/sql-parser), is primarily focused on the MySQL dialect.
It can also read PostgreSQL dumps provided they are in the *plain text (and not the 'custom') format*. A column with a type it does not know, such as a custom enum type, is inferred as `mixed`.

If you install [phpmyadmin/sql-parser](https://github.com/phpmyadmin/sql-parser) (tested with `^5.9`), Larastan will automatically switch to that parser at runtime with no additional configuration. When the package is missing or cannot be loaded, Larastan silently falls back to the bundled parser. A schema file that phpmyadmin/sql-parser cannot parse is also read with the bundled parser. If the switch does not occur, verify that Composer autoloads have been regenerated (`composer dump-autoload`) and that only one version of `phpmyadmin/sql-parser` is present in your dependency tree.

If your dump still cannot be read, you can:
1. Use the [laravel-ide-helper](https://github.com/barryvdh/laravel-ide-helper) package to write PHPDocs directly to the Models. 
2. Use the [laravel-migrations-generator](https://github.com/kitloong/laravel-migrations-generator) to generate migration files (or a singular squashed migration file) for Larastan to scan with the `databaseMigrationsPath` setting.

## `disableSchemaScan`
**default**: `false`

You can disable use this config to disable schema scanning.

### Example
```neon
parameters:
    disableSchemaScan: true
```

## `checkModelProperties`
**default**: `false`

This config parameter enables the checks for model properties that are passed to methods. You can read the details [here](rules.md#modelpropertyrule).

To enable you can set it to `true`:

```neon
parameters:
    checkModelProperties: true
```

## `checkModelAppends`
**default**: `true`

This config parameter enables the checks the model's $appends property for computed properties. You can read the details [here](rules.md#modelappendsrule).

To disable you can set it to `false`:

```neon
parameters:
    checkModelAppends: false
```

## `parseModelCastsMethod`
**default**: `false`

By default, Larastan only relies on the return type of the `casts()` method to infer cast definitions.
When this option is enabled, Larastan parses the `casts()` method body and uses the returned array values
to determine cast types.

This can improve inference when you build casts using class constants or concatenation, but it requires
parsing the source file thus it might be slower and is disabled by default for that reason.

### Example
```php
class User extends Model
{
    protected function casts(): array
    {
        return [
            'string' => \Illuminate\Database\Eloquent\Casts\AsStringable::class . ':argument',
        ];
    }
}
```

```neon
parameters:
    parseModelCastsMethod: true
```

## `pivotTypesInCollections`
**default**: `false`

Models loaded through a `BelongsToMany` or `MorphToMany` relation carry their pivot model, and Larastan types it on
single results such as `$user->roles()->first()->pivot`. By default, collections of these models, like
`$user->roles` or `$user->roles()->get()`, are typed with the plain model, so accessing the pivot on their items is
reported as an undefined property.

When this option is enabled, these collections keep the pivot property, including a custom accessor name set with
`as()`:

```php
/** @return BelongsToMany<Podcast, $this, Subscription, 'subscription'> */
public function podcasts(): BelongsToMany
{
    return $this->belongsToMany(Podcast::class)->as('subscription')->using(Subscription::class);
}

$user->podcasts->first()?->subscription; // Subscription|null
```

Collection value types are invariant, so a collection with the pivot property is not accepted where a collection of
the plain model is declared. After enabling this option, change declarations such as `Collection<int, Podcast>` that
receive these collections to `Collection<int, Podcast&object{subscription: Subscription}>`.

```neon
parameters:
    pivotTypesInCollections: true
```

## `resolveDynamicRelations`
**default**: `false`

Relations registered with `Model::resolveRelationUsing()` exist only once the application has booted, so by default
calling them is reported as an undefined method or property. When this option is enabled, Larastan reads the relations
registered while it boots the application and infers each one from the closure resolving it:

```php
// In the boot() method of a service provider
Product::resolveRelationUsing('inventories', fn (Product $product) => $product->hasMany(Inventory::class));

$product->inventories(); // HasMany<Inventory, Product>
$product->inventories; // Collection<int, Inventory>
```

As at runtime, a relation registered for a model is also found on the models extending it, and it takes precedence over
a method of the query builder with the same name. When the parameter of the closure has no type, it is inferred as the
model the relation is called on.

When a file registering relations for a model changes, the result cache analyses the files using that model again. A
relation registered in a file that registered none for that model before is noticed only after the files using it change
or the result cache is cleared.

```neon
parameters:
    resolveDynamicRelations: true
```

## `checkConfigTypes`
**default**: `false`

This config parameter enables the checks for `config` helper function return type and `\Illuminate\Config\Repository::get` method return type.

Each config file is analysed on its own, so variables assigned before its `return` and its `use` imports are taken into account, whichever file reads the config. A config file with more than one `return` outside functions and classes has no inferred types.

When a config file is created, changed or deleted, the result cache analyses the files reading its keys again.

By default, Larastan assumes your config files are under `/config` directory. It uses `config_path` function from Laravel to determine this. But if you have unconventional config file structure, you can use `configDirectories` config parameter to tell Larastan where your config files are stored.

```neon
parameters:
    configDirectories:
        - src/config
        - modules/*/config
```

### Example
With this parameter enabled, the following code
```php
// config/auth.php
return [
    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],
];

// test.php
echo config('auth.defaults');
```

would give an error:
```
Parameter #1 (array{guard: 'web', passwords: 'users'}) of echo cannot be converted to string.
```

### Performance
Larastan parses the config files to be able to understand their structure. But it does this lazily. Only the config files that were accessed during the analysis will be parsed. Also, it has internal caching mechanisms so that one file will not be parsed twice.

**Note**: Although everything is done lazily, parsing big number of config files might add a little bit of overhead. Use with caution.

## `generalizeEnvReturnType`
**default**: `false`

This config parameter, if enabled, will generalize the return type of `env` function if the default argument is passed. For example:
```php
$foo = env('FOO', 'bar');
\PHPStan\dumpType($foo);
```

will dump `string` when the parameter is enabled. Or
```php
$foo = env('FOO', fn() => 'bar');
\PHPStan\dumpType($foo);
```
will also dump `string` when the parameter is enabled.

The reasoning behind it is that the default value is always used when the environment variable is not set. And for almost all the cases the default value should be the same type as the actual env variable. So it makes sense to generalize the return type to the type of the default value.

A `null` default says nothing about the variable's type, so `env('FOO', null)` keeps the return type of `env('FOO')`.

## `generalizeConsoleInputTypes`
**default**: `false`

Larastan types the values of a console command's arguments and options as `string`, which is what the command line passes. `Artisan::call()`, `$this->call()`, `Artisan::queue()` and the `artisan()` test helper pass the values of their array input through unchanged instead:

```php
Artisan::call('users:retry', ['--user-id' => 49]); // $this->option('user-id') is int(49)
```

When this parameter is enabled, those values are typed as `bool|float|int|string`. Flags, array arguments and options, nullability and defaults keep their types. For `{--user-id=}`:

```php
\PHPStan\dumpType($this->option('user-id'));
```

will dump `bool|float|int|string|null` instead of `string|null`, so a check such as `is_string($this->option('user-id'))` is no longer reported as always true.

## `redisDriver`
**default**: `null`

Chooses which Redis facade and connection stubs Larastan loads.

| Value | Stubs |
| --- | --- |
| `null` | Resolve from Laravel config `database.redis.client`. Use `phpredis` or `predis` when that config matches; otherwise load the generic stubs. |
| `phpredis` | `PhpRedisFacade` and `PhpRedisConnection` (Laravel `PhpRedisConnection` method signatures). |
| `predis` | `PredisFacade` and `PredisConnection`. |

```neon
parameters:
    redisDriver: phpredis
```
