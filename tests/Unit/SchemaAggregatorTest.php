<?php

declare(strict_types=1);

namespace Tests\Unit;

use Larastan\Larastan\Properties\SchemaAggregator;
use Larastan\Larastan\SQL\IamcalSqlParser;
use PHPStan\Reflection\InitializerExprTypeResolver;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

use function array_keys;
use function sprintf;

use const PHP_VERSION_ID;

final class SchemaAggregatorTest extends PHPStanTestCase
{
    /** @return iterable<string, array{string}> */
    public static function tableConstants(): iterable
    {
        yield 'untyped' => ['Constants::USERS'];
        yield 'PHPDoc type' => ['Constants::DOCUMENTED_USERS'];
        yield 'inherited initializer' => ['InheritedConstants::DOCUMENTED_USERS'];

        if (PHP_VERSION_ID < 80300) {
            return;
        }

        yield 'native type' => ['TypedConstants::USERS'];
        yield 'typed expression' => ['TypedConstants::CONCATENATED_USERS'];
    }

    #[Test]
    #[DataProvider('tableConstants')]
    public function it_resolves_table_constant_initializers(string $constant): void
    {
        $parser     = self::getContainer()->getService('currentPhpVersionSimpleDirectParser');
        $aggregator = new SchemaAggregator(
            $this->createReflectionProvider(),
            self::getContainer()->getByType(InitializerExprTypeResolver::class),
            new IamcalSqlParser(),
        );
        $statements = $parser->parseString(sprintf(<<<'PHP'
<?php

namespace Tests\Unit\SchemaAggregatorConstants;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable
{
    public function up(): void
    {
        Schema::create(%1$s, function (Blueprint $table) {
            $table->id();
        });

        Schema::table(%1$s, function (Blueprint $table) {
            $table->string('email')->nullable();
        });
    }
}
PHP, $constant));

        $aggregator->addStatements($statements);

        self::assertArrayHasKey('users', $aggregator->tables);
        self::assertSame(['id', 'email'], array_keys($aggregator->tables['users']->columns));
        self::assertSame('string', $aggregator->tables['users']->columns['email']->readableType);
        self::assertTrue($aggregator->tables['users']->columns['email']->nullable);
    }

    #[Test]
    public function it_applies_create_table_sql_from_statement_calls(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            DB::statement('CREATE TABLE `users` (
                `id` int unsigned NOT NULL,
                `email` varchar(255) DEFAULT NULL
            )');

            Schema::table('users', function (Blueprint $table) {
                $table->string('name');
            });

            DB::connection('mysql')->statement('CREATE TABLE `reports` (`id` int unsigned NOT NULL)');

            \Illuminate\Support\Facades\DB::unprepared(<<<'SQL'
                CREATE TABLE `posts` (`id` int NOT NULL);
                CREATE TABLE `comments` (`id` int NOT NULL, `body` varchar(255) NULL);
            SQL);
        PHP);

        self::assertSame(['id', 'email', 'name'], array_keys($aggregator->tables['users']->columns));
        self::assertSame('non-negative-int', $aggregator->tables['users']->columns['id']->readableType);
        self::assertFalse($aggregator->tables['users']->columns['id']->nullable);
        self::assertSame('string', $aggregator->tables['users']->columns['email']->readableType);
        self::assertTrue($aggregator->tables['users']->columns['email']->nullable);
        self::assertSame('string', $aggregator->tables['users']->columns['name']->readableType);

        self::assertSame(['id'], array_keys($aggregator->tables['reports']->columns));
        self::assertSame('non-negative-int', $aggregator->tables['reports']->columns['id']->readableType);
        self::assertFalse($aggregator->tables['reports']->columns['id']->nullable);

        self::assertSame(['id'], array_keys($aggregator->tables['posts']->columns));
        self::assertSame('int', $aggregator->tables['posts']->columns['id']->readableType);
        self::assertSame(['id', 'body'], array_keys($aggregator->tables['comments']->columns));
        self::assertTrue($aggregator->tables['comments']->columns['body']->nullable);
    }

    #[Test]
    public function it_applies_postgresql_set_schema_and_rename_table_statements(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('etapas_censo', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('codigo_etapa');
                $table->string('descricao_etapa', 255);
            });

            DB::statement('CREATE SCHEMA IF NOT EXISTS censo');
            DB::statement('ALTER TABLE public.etapas_censo SET SCHEMA censo');
            DB::statement('ALTER TABLE censo.etapas_censo RENAME TO etapas');
        PHP);

        self::assertArrayNotHasKey('etapas_censo', $aggregator->tables);
        self::assertArrayNotHasKey('censo.etapas_censo', $aggregator->tables);
        self::assertArrayHasKey('censo.etapas', $aggregator->tables);
        self::assertSame('censo.etapas', $aggregator->tables['censo.etapas']->name);
        self::assertSame(['id', 'codigo_etapa', 'descricao_etapa'], array_keys($aggregator->tables['censo.etapas']->columns));
        self::assertSame('string', $aggregator->tables['censo.etapas']->columns['descricao_etapa']->readableType);
    }

    #[Test]
    public function it_handles_quoted_identifiers_multi_statement_unprepared_and_distinct_schemas(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('etapas', function (Blueprint $table) {
                $table->id();
                $table->string('public_col');
            });

            Schema::create('censo.etapas', function (Blueprint $table) {
                $table->id();
                $table->string('censo_col');
            });

            Schema::create('raw_items', function (Blueprint $table) {
                $table->id();
                $table->string('label');
            });

            Schema::create('foo$bar$baz', function (Blueprint $table) {
                $table->id();
                $table->string('dollar_col');
            });

            Schema::create('semi;items', function (Blueprint $table) {
                $table->id();
                $table->string('quoted_col');
            });

            DB::unprepared(<<<'SQL'
                SELECT $note$don't; split$note$;
                CREATE FUNCTION touch_etapas() RETURNS text AS $fn$
                    PERFORM 1;
                    ALTER TABLE "censo"."etapas" RENAME TO "wrong_from_function";
                    RETURN 'ok';
                $fn$ LANGUAGE plpgsql;
                /* outer /* nested; */ comment */
                ALTER TABLE IF EXISTS ONLY "censo"."etapas" RENAME TO "etapas_v2";
                ALTER TABLE other.etapas SET SCHEMA wrong_schema;
                ALTER TABLE "PUBLIC"."etapas" SET SCHEMA wrong_public;
                -- line comment; before live alter
                ALTER TABLE "public"."etapas" SET SCHEMA "archive";
                ALTER TABLE "semi;items" RENAME TO "semi;renamed";
                ALTER TABLE foo$bar$baz SET SCHEMA censo;
                ALTER TABLE raw_items SET SCHEMA censo;
                ALTER TABLE untracked_items RENAME TO ignored_items;
            SQL);
        PHP);

        self::assertArrayNotHasKey('etapas', $aggregator->tables);
        self::assertArrayNotHasKey('censo.etapas', $aggregator->tables);
        self::assertArrayNotHasKey('censo.wrong_from_function', $aggregator->tables);
        self::assertArrayNotHasKey('wrong_schema.etapas', $aggregator->tables);
        self::assertArrayNotHasKey('wrong_public.etapas', $aggregator->tables);
        self::assertArrayNotHasKey('semi;items', $aggregator->tables);
        self::assertArrayNotHasKey('foo$bar$baz', $aggregator->tables);
        self::assertArrayNotHasKey('raw_items', $aggregator->tables);
        self::assertArrayNotHasKey('ignored_items', $aggregator->tables);
        self::assertArrayHasKey('censo.etapas_v2', $aggregator->tables);
        self::assertArrayHasKey('archive.etapas', $aggregator->tables);
        self::assertArrayHasKey('semi;renamed', $aggregator->tables);
        self::assertArrayHasKey('censo.foo$bar$baz', $aggregator->tables);
        self::assertArrayHasKey('censo.raw_items', $aggregator->tables);
        self::assertSame(['id', 'censo_col'], array_keys($aggregator->tables['censo.etapas_v2']->columns));
        self::assertSame(['id', 'public_col'], array_keys($aggregator->tables['archive.etapas']->columns));
        self::assertSame(['id', 'quoted_col'], array_keys($aggregator->tables['semi;renamed']->columns));
        self::assertSame(['id', 'dollar_col'], array_keys($aggregator->tables['censo.foo$bar$baz']->columns));
        self::assertSame(['id', 'label'], array_keys($aggregator->tables['censo.raw_items']->columns));
    }

    #[Test]
    public function it_preserves_unqualified_name_for_public_schema_renames_and_moves(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('old_items', function (Blueprint $table) {
                $table->id();
                $table->string('title');
            });

            Schema::create('censo.moved_back', function (Blueprint $table) {
                $table->id();
                $table->string('code');
            });

            Schema::create('public.explicit_items', function (Blueprint $table) {
                $table->id();
                $table->string('flag');
            });

            Schema::create('PUBLIC.upper_items', function (Blueprint $table) {
                $table->id();
                $table->string('upper_flag');
            });

            Schema::create('to_upper_public', function (Blueprint $table) {
                $table->id();
                $table->string('target_flag');
            });

            DB::statement('ALTER TABLE public.old_items RENAME TO new_items');
            DB::statement('ALTER TABLE public.new_items SET SCHEMA public');
            DB::statement('ALTER TABLE censo.moved_back SET SCHEMA public');
            DB::statement('ALTER TABLE moved_back RENAME TO restored_items');
            DB::statement('ALTER TABLE PUBLIC.explicit_items SET SCHEMA PUBLIC');
            DB::statement('ALTER TABLE PUBLIC.upper_items SET SCHEMA wrong_upper');
            DB::statement('ALTER TABLE "PUBLIC"."upper_items" SET SCHEMA public');
            DB::statement('ALTER TABLE to_upper_public SET SCHEMA "PUBLIC"');
        PHP);

        self::assertArrayNotHasKey('old_items', $aggregator->tables);
        self::assertArrayNotHasKey('public.new_items', $aggregator->tables);
        self::assertArrayNotHasKey('censo.moved_back', $aggregator->tables);
        self::assertArrayNotHasKey('public.moved_back', $aggregator->tables);
        self::assertArrayNotHasKey('moved_back', $aggregator->tables);
        self::assertArrayNotHasKey('PUBLIC.explicit_items', $aggregator->tables);
        self::assertArrayNotHasKey('wrong_upper.upper_items', $aggregator->tables);
        self::assertArrayNotHasKey('PUBLIC.upper_items', $aggregator->tables);
        self::assertArrayNotHasKey('public.upper_items', $aggregator->tables);
        self::assertArrayNotHasKey('to_upper_public', $aggregator->tables);
        self::assertArrayHasKey('new_items', $aggregator->tables);
        self::assertArrayHasKey('restored_items', $aggregator->tables);
        self::assertArrayHasKey('public.explicit_items', $aggregator->tables);
        self::assertArrayHasKey('upper_items', $aggregator->tables);
        self::assertArrayHasKey('PUBLIC.to_upper_public', $aggregator->tables);
        self::assertSame(['id', 'title'], array_keys($aggregator->tables['new_items']->columns));
        self::assertSame(['id', 'code'], array_keys($aggregator->tables['restored_items']->columns));
        self::assertSame(['id', 'flag'], array_keys($aggregator->tables['public.explicit_items']->columns));
        self::assertSame(['id', 'upper_flag'], array_keys($aggregator->tables['upper_items']->columns));
        self::assertSame(['id', 'target_flag'], array_keys($aggregator->tables['PUBLIC.to_upper_public']->columns));
    }

    #[Test]
    public function it_ignores_sql_the_parser_does_not_apply(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('users', function (Blueprint $table) {
                $table->string('name');
            });

            DB::statement('ALTER TABLE users RENAME COLUMN name TO full_name');
            DB::statement('ALTER TABLE public.etapas_censo SET SCHEMA censo');
            DB::statement('INSERT INTO users (name) VALUES (1)');
            DB::unprepared('CREATE SCHEMA IF NOT EXISTS censo');
            DB::statement('CREATE TABLE `users` (`id` int unsigned NOT NULL)');

            $sql = 'CREATE TABLE `skipped` (`id` int NOT NULL)';
            DB::statement($sql);
        PHP);

        self::assertSame(['users'], array_keys($aggregator->tables));
        self::assertArrayHasKey('name', $aggregator->tables['users']->columns);
        self::assertArrayNotHasKey('id', $aggregator->tables['users']->columns);
        self::assertArrayNotHasKey('full_name', $aggregator->tables['users']->columns);
    }

    #[Test]
    public function it_keeps_columns_recorded_by_the_schema_builder(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('users', function (Blueprint $table) {
                $table->string('name');
            });

            DB::statement('CREATE TABLE `users` (`id` int NOT NULL)');
        PHP);

        self::assertSame(['name'], array_keys($aggregator->tables['users']->columns));
        self::assertSame('string', $aggregator->tables['users']->columns['name']->readableType);
    }

    #[Test]
    public function it_ignores_sql_the_parser_rejects(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('users', function (Blueprint $table) {
                $table->string('name');
            });

            DB::statement('CREATE TABLE `broken (id INT)');
        PHP);

        self::assertSame(['name'], array_keys($aggregator->tables['users']->columns));
    }

    /** @return iterable<string, array{string}> */
    public static function indexMethodCalls(): iterable
    {
        yield 'fullText' => ["\$table->fullText('body');"];
        yield 'dropFullText' => ["\$table->dropFullText('posts_body_fulltext');"];
        yield 'spatialIndex' => ["\$table->spatialIndex('location');"];
        yield 'dropSpatialIndex' => ["\$table->dropSpatialIndex('posts_location_spatialindex');"];
        yield 'vectorIndex' => ["\$table->vectorIndex('embedding');"];
        yield 'rawIndex' => ["\$table->rawIndex('lower(body)', 'posts_body_lower_index');"];
    }

    #[Test]
    #[DataProvider('indexMethodCalls')]
    public function it_keeps_columns_unchanged_by_index_methods(string $indexMethodCall): void
    {
        $parser     = self::getContainer()->getService('currentPhpVersionSimpleDirectParser');
        $aggregator = new SchemaAggregator(
            $this->createReflectionProvider(),
            self::getContainer()->getByType(InitializerExprTypeResolver::class),
            new IamcalSqlParser(),
        );
        $statements = $parser->parseString(sprintf(<<<'PHP'
<?php

namespace Tests\Unit\SchemaAggregatorIndexes;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePostsTable
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('body')->nullable();
            $table->point('location')->nullable();
            $table->vector('embedding', 3)->nullable();
        });

        Schema::table('posts', function (Blueprint $table) {
            %1$s
        });
    }
}
PHP, $indexMethodCall));

        $aggregator->addStatements($statements);

        $columns = [];

        foreach ($aggregator->tables['posts']->columns as $name => $column) {
            $columns[$name] = [$column->readableType, $column->nullable];
        }

        self::assertSame([
            'id' => ['non-negative-int', false],
            'body' => ['string', true],
            'location' => ['mixed', true],
            'embedding' => ['mixed', true],
        ], $columns);
    }

    #[Test]
    public function it_reads_the_nullability_of_time_zone_year_and_soft_delete_columns(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('events', function (Blueprint $table) {
                $table->timestampTz('starts_at');
                $table->timeTz('opens_at');
                $table->year('founded_in');
                $table->timestampTz('published_at')->nullable();
                $table->softDeletesDatetime();
            });
        PHP);

        $columns = [];

        foreach ($aggregator->tables['events']->columns as $name => $column) {
            $columns[$name] = [$column->readableType, $column->nullable];
        }

        self::assertSame([
            'starts_at' => ['string', false],
            'opens_at' => ['string', false],
            'founded_in' => ['int|numeric-string', false],
            'published_at' => ['string', true],
            'deleted_at' => ['string', true],
        ], $columns);
    }

    #[Test]
    public function it_reads_the_columns_of_datetimes(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('events', function (Blueprint $table) {
                $table->datetimes();
            });
        PHP);

        $columns = [];

        foreach ($aggregator->tables['events']->columns as $name => $column) {
            $columns[$name] = [$column->readableType, $column->nullable];
        }

        self::assertSame([
            'created_at' => ['string', true],
            'updated_at' => ['string', true],
        ], $columns);
    }

    #[Test]
    public function it_resolves_column_name_constants(): void
    {
        $parser     = self::getContainer()->getService('currentPhpVersionSimpleDirectParser');
        $aggregator = new SchemaAggregator(
            $this->createReflectionProvider(),
            self::getContainer()->getByType(InitializerExprTypeResolver::class),
            new IamcalSqlParser(),
        );
        $statements = $parser->parseString(<<<'PHP'
<?php

namespace Tests\Unit\SchemaAggregatorConstants;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCompensationsTable
{
    public function up(): void
    {
        Schema::create('compensations', function (Blueprint $table) {
            $table->id();
            $table->decimal(Constants::AMOUNT, 10, 2)->nullable();
            $table->string(Constants::MISSING);
            $table->string(Constants::class);
        });
    }
}
PHP);

        $aggregator->addStatements($statements);

        self::assertSame(['id', 'amount'], array_keys($aggregator->tables['compensations']->columns));
        self::assertSame('float', $aggregator->tables['compensations']->columns['amount']->readableType);
        self::assertTrue($aggregator->tables['compensations']->columns['amount']->nullable);
    }

    #[Test]
    public function it_reads_columns_from_morph_methods(): void
    {
        $parser     = self::getContainer()->getService('currentPhpVersionSimpleDirectParser');
        $aggregator = new SchemaAggregator(
            $this->createReflectionProvider(),
            self::getContainer()->getByType(InitializerExprTypeResolver::class),
            new IamcalSqlParser(),
        );
        $statements = $parser->parseString(<<<'PHP'
<?php

namespace Tests\Unit\SchemaAggregatorMorphs;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAttachmentsTable
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->numericMorphs('numeric');
            $table->nullableNumericMorphs('nullable_numeric');
            $table->uuidMorphs('uuid');
            $table->nullableUuidMorphs('nullable_uuid');
            $table->ulidMorphs('ulid');
            $table->nullableUlidMorphs('nullable_ulid');
        });
    }
}
PHP);

        $aggregator->addStatements($statements);

        $columns = [];

        foreach ($aggregator->tables['attachments']->columns as $name => $column) {
            $columns[$name] = [$column->readableType, $column->nullable];
        }

        self::assertSame([
            'numeric_type' => ['string', false],
            'numeric_id' => ['non-negative-int', false],
            'nullable_numeric_type' => ['string', true],
            'nullable_numeric_id' => ['non-negative-int', true],
            'uuid_type' => ['string', false],
            'uuid_id' => ['string', false],
            'nullable_uuid_type' => ['string', true],
            'nullable_uuid_id' => ['string', true],
            'ulid_type' => ['string', false],
            'ulid_id' => ['string', false],
            'nullable_ulid_type' => ['string', true],
            'nullable_ulid_id' => ['string', true],
        ], $columns);
    }

    #[Test]
    public function it_reads_columns_from_foreign_id_for_methods(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('countries', function (Blueprint $table) {
                $table->string('code', 2)->primary();
            });

            Schema::create('cities', function (Blueprint $table) {
                $table->foreignIdFor(Country::class);
                $table->foreignUuidFor(\App\UuidModel::class);
                $table->foreignUlidFor(\App\UlidModel::class, 'custom_foreign_ulid_for_name')->nullable();
            });
        PHP);

        $columns = [];

        foreach ($aggregator->tables['cities']->columns as $name => $column) {
            $columns[$name] = [$column->readableType, $column->nullable];
        }

        self::assertSame([
            'country_code' => ['string', false],
            'uuid_model_id' => ['string', false],
            'custom_foreign_ulid_for_name' => ['string', true],
        ], $columns);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function droppedForeignIds(): iterable
    {
        yield 'explicit column' => ["ModelWithoutDefaultForeignKey::class, 'editor_id'", ['user_id']];
        yield 'reversed named arguments' => ["column: 'editor_id', model: \App\User::class", ['user_id']];
        yield 'null column' => ['\App\User::class, null', ['editor_id']];
        yield 'empty column' => ["\App\User::class, ''", ['editor_id']];
        yield 'unknown column' => ['\App\User::class, $column', ['user_id', 'editor_id']];
    }

    /** @param list<string> $remaining */
    #[Test]
    #[DataProvider('droppedForeignIds')]
    public function it_drops_only_the_resolved_foreign_id(string $arguments, array $remaining): void
    {
        $aggregator = $this->aggregateMigration(sprintf(<<<'PHP'
            Schema::create('posts', function (Blueprint $table) {
                $table->foreignId('user_id')->constrained();
                $table->foreignId('editor_id')->constrained('users');
            });

            Schema::table('posts', function (Blueprint $table) {
                $table->dropConstrainedForeignIdFor(%s);
            });
        PHP, $arguments));

        self::assertSame($remaining, array_keys($aggregator->tables['posts']->columns));
    }

    #[Test]
    public function it_records_the_tables_giving_foreign_id_for_columns_their_type(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('countries', function (Blueprint $table) {
                $table->string('code', 2)->primary();
            });

            Schema::create('users', function (Blueprint $table) {
                $table->foreignIdFor(Country::class, 'id')->primary();
            });

            Schema::create('cities', function (Blueprint $table) {
                $table->foreignIdFor(\App\User::class);
            });

            Schema::drop('users');
        PHP);

        self::assertSame('string', $aggregator->tables['cities']->columns['user_id']->readableType);
        self::assertSame(['users', 'countries'], array_keys($aggregator->tables['cities']->references));
        self::assertSame([], $aggregator->tables['countries']->references);
    }

    #[Test]
    public function it_reads_foreign_id_for_columns_of_unknown_models(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('cities', function (Blueprint $table) {
                $table->foreignIdFor(MissingModel::class);
            });
        PHP);

        self::assertSame(['missing_model_id'], array_keys($aggregator->tables['cities']->columns));
        self::assertSame('int', $aggregator->tables['cities']->columns['missing_model_id']->readableType);
    }

    /** @return iterable<string, array{string}> */
    public static function enumCases(): iterable
    {
        yield 'pure' => ['PureStatus::Draft'];
        yield 'backed' => ['BackedStatus::Draft'];
    }

    #[Test]
    #[DataProvider('enumCases')]
    public function it_skips_enum_cases_as_table_and_column_names(string $case): void
    {
        $parser     = self::getContainer()->getService('currentPhpVersionSimpleDirectParser');
        $aggregator = new SchemaAggregator(
            $this->createReflectionProvider(),
            self::getContainer()->getByType(InitializerExprTypeResolver::class),
            new IamcalSqlParser(),
        );
        $statements = $parser->parseString(sprintf(<<<'PHP'
<?php

namespace Tests\Unit\SchemaAggregatorConstants;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStatusesTable
{
    public function up(): void
    {
        Schema::create('statuses', function (Blueprint $table) {
            $table->id();
            $table->string(%1$s);
        });

        Schema::create(%1$s, function (Blueprint $table) {
            $table->id();
        });
    }
}
PHP, $case));

        $aggregator->addStatements($statements);

        self::assertSame(['statuses'], array_keys($aggregator->tables));
        self::assertSame(['id'], array_keys($aggregator->tables['statuses']->columns));
    }

    #[Test]
    public function it_reads_schema_column_changes_with_reordered_named_arguments(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('country');
            });

            Schema::dropColumns(columns: 'country', table: 'users');
            Schema::whenTableDoesntHaveColumn(column: 'age', table: 'users', callback: fn (Blueprint $table) => $table->integer('age'));
            Schema::connection('mysql')->whenTableDoesntHaveIndex('users', callback: fn (Blueprint $table) => $table->string('email')->unique(), index: ['email']);
        PHP);

        self::assertSame(['id', 'age', 'email'], array_keys($aggregator->tables['users']->columns));
    }

    #[Test]
    public function it_reads_arrow_function_migration_callbacks(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('users', fn (Blueprint $table) => $table->id());

            Schema::table('users', fn (Blueprint $table) => $table->string('kyc_status')->nullable());

            Schema::table('users', function (Blueprint $table) {
                $table->after('id', fn (Blueprint $table) => $table->integer('age'));
            });
        PHP);

        self::assertSame(['id', 'kyc_status', 'age'], array_keys($aggregator->tables['users']->columns));
        self::assertSame('string', $aggregator->tables['users']->columns['kyc_status']->readableType);
        self::assertTrue($aggregator->tables['users']->columns['kyc_status']->nullable);
        self::assertSame('int', $aggregator->tables['users']->columns['age']->readableType);
    }

    #[Test]
    public function it_skips_arrow_function_callbacks_without_a_blueprint_parameter(): void
    {
        $aggregator = $this->aggregateMigration(<<<'PHP'
            Schema::create('users', fn (Blueprint $table) => $table->id());

            Schema::table('users', fn (NotABlueprint $table) => $table->string('name'));

            Schema::table('users', fn () => null);

            Schema::table('users', function (Blueprint $table) {
                $table->after('id', fn () => null);
            });
        PHP);

        self::assertSame(['id'], array_keys($aggregator->tables['users']->columns));
    }

    private function aggregateMigration(string $body): SchemaAggregator
    {
        $parser     = self::getContainer()->getService('currentPhpVersionSimpleDirectParser');
        $aggregator = new SchemaAggregator(
            $this->createReflectionProvider(),
            self::getContainer()->getByType(InitializerExprTypeResolver::class),
            new IamcalSqlParser(),
        );

        $aggregator->addStatements($parser->parseString(<<<PHP
            <?php

            namespace Tests\Unit\SchemaAggregatorConstants;

            use Illuminate\Database\Schema\Blueprint;
            use Illuminate\Support\Facades\DB;
            use Illuminate\Support\Facades\Schema;

            class MoveTable
            {
                public function up(): void
                {
            $body
                }
            }
            PHP));

        return $aggregator;
    }
}
