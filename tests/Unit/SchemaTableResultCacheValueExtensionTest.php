<?php

declare(strict_types=1);

namespace Tests\Unit;

use Larastan\Larastan\Properties\MigrationHelper;
use Larastan\Larastan\Properties\SchemaFingerprinter;
use Larastan\Larastan\Properties\SchemaTableResultCacheValueExtension;
use Larastan\Larastan\Properties\SquashedMigrationHelper;
use PHPStan\File\FileHelper;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestConfig;
use Tests\Unit\data\ModelNeedingApplication;

use function array_map;
use function file_put_contents;
use function glob;
use function is_dir;
use function mkdir;
use function rmdir;
use function sprintf;
use function sys_get_temp_dir;
use function time;
use function touch;
use function uniqid;
use function unlink;

#[CoversClass(SchemaFingerprinter::class)]
#[CoversClass(SchemaTableResultCacheValueExtension::class)]
final class SchemaTableResultCacheValueExtensionTest extends PHPStanTestCase
{
    private string $directory;

    private int $migrationTime;

    protected function setUp(): void
    {
        $this->directory     = sys_get_temp_dir() . '/larastan_schema_tables_' . uniqid();
        $this->migrationTime = time();

        mkdir($this->directory . '/migrations', 0777, true);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->directory . '/migrations/*') ?: []);
        rmdir($this->directory . '/migrations');

        if (is_dir($this->directory . '/schema')) {
            array_map(unlink(...), glob($this->directory . '/schema/*') ?: []);
            rmdir($this->directory . '/schema');
        }

        rmdir($this->directory);
    }

    /** @return iterable<string, array{string, string}> */
    public static function editsKeepingTheColumns(): iterable
    {
        $create = "Schema::create('users', function (Blueprint \$table) { \$table->string('email'); });";

        yield 'comments and formatting' => [
            $create,
            "// The users\nSchema::create(\"users\", function (Blueprint \$table) {\n    /* sign in */ \$table\n        ->string('email');\n    // end\n});",
        ];

        yield 'migration of another table' => [$create, $create . " Schema::create('posts', function (Blueprint \$table) { \$table->id(); });"];

        yield 'indexes' => [
            $create,
            $create . " Schema::table('users', function (Blueprint \$table) { \$table->index('email')->algorithm('hash'); if (true) { \$table->dropUnique('email'); } });",
        ];

        yield 'index before a table creation' => [$create, "Schema::table('posts', fn (Blueprint \$table) => \$table->index('title'));" . $create];
        yield 'index in an arrow function' => [$create, $create . " Schema::table('users', fn (Blueprint \$table) => \$table->unique('email'));"];
        yield 'index in a conditional callback' => [$create, $create . " Schema::whenTableDoesntHaveIndex('users', 'email', fn (Blueprint \$table) => \$table->index('email'));"];
        yield 'index in a reordered callback' => [$create, $create . " Schema::whenTableDoesntHaveIndex('users', callback: fn (Blueprint \$table) => \$table->index('email'), index: ['email']);"];
        yield 'table name that is not read' => [$create, $create . ' Schema::dropIfExists($name);'];
    }

    #[DataProvider('editsKeepingTheColumns')]
    #[Test]
    public function it_keeps_the_value_of_a_table_when_its_columns_stay_the_same(string $before, string $after): void
    {
        $this->writeMigration('2020_01_01_000000_users.php', $before);

        $value = $this->valueOf('users');

        $this->writeMigration('2020_01_01_000000_users.php', $after);

        self::assertSame($value, $this->valueOf('users'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function editsChangingTheColumns(): iterable
    {
        $create = "Schema::create('users', function (Blueprint \$table) { \$table->string('email'); });";
        $people = "Schema::create('people', function (Blueprint \$table) { \$table->string('email'); });";

        yield 'new table' => ['', $create];
        yield 'changed column' => [$create, "Schema::create('users', function (Blueprint \$table) { \$table->string('email')->nullable(); });"];
        yield 'new column next to an index' => [$create, $create . " Schema::table('users', function (Blueprint \$table) { \$table->index('email'); \$table->id(); });"];
        yield 'another connection' => [$create, $create . " Schema::connection('mysql')->table('users', fn (Blueprint \$table) => \$table->id());"];
        yield 'nested statement' => [$create, $create . " DB::transaction(function () { Schema::table('users', fn (Blueprint \$table) => \$table->id()); });"];
        yield 'dropped columns' => [$create, $create . " Schema::dropColumns('users', 'email');"];
        yield 'reordered dropped columns' => [$create, $create . " Schema::dropColumns(columns: 'email', table: 'users');"];
        yield 'reordered conditional column' => [$create, $create . " Schema::whenTableDoesntHaveColumn(column: 'age', table: 'users', callback: fn (Blueprint \$table) => \$table->integer('age'));"];

        foreach (['whenTableHasColumn', 'whenTableDoesntHaveColumn', 'whenTableHasIndex', 'whenTableDoesntHaveIndex'] as $method) {
            yield $method => [$create, $create . ' Schema::' . $method . "('users', 'name', fn (Blueprint \$table) => \$table->string('name'));"];
        }

        yield 'dropped table' => [$create, $create . " Schema::drop('users');"];
        yield 'raw statement' => ['', "DB::statement('CREATE TABLE `users` (`id` int NOT NULL)');"];

        $orders = "Schema::create('orders', fn (Blueprint \$table) => \$table->foreignIdFor(\\App\\User::class));";
        $users  = "Schema::create('users', fn (Blueprint \$table) => \$table->uuid('id'));";
        $sql    = "DB::statement('CREATE TABLE `users` (`id` varchar(36) NOT NULL)');";

        yield 'referenced table moved before foreignIdFor' => [$orders . $users, $users . $orders];
        yield 'referenced SQL table moved before foreignIdFor' => [$orders . $sql, $sql . $orders];

        // The class can be edited or not be loadable, so the statement counts for every table
        yield 'table named with a constant' => [$create, $create . ' Schema::table(\\App\\User::TABLE, fn (Blueprint $table) => $table->id());'];

        yield 'table renamed from a changed one' => [
            $people . " Schema::rename('people', 'users');",
            "Schema::create('people', function (Blueprint \$table) { \$table->string('name'); }); Schema::rename('people', 'users');",
        ];

        yield 'table renamed in a closure from a changed one' => [
            $people . " Schema::table('people', function (Blueprint \$table) { \$table->rename('users'); });",
            "Schema::create('people', function (Blueprint \$table) { \$table->string('name'); }); Schema::table('people', function (Blueprint \$table) { \$table->rename('users'); });",
        ];

        yield 'table renamed from one named with a constant' => [
            $people . " Schema::table(\\App\\User::TABLE, function (Blueprint \$table) { \$table->rename('users'); });",
            "Schema::create('people', function (Blueprint \$table) { \$table->string('name'); }); Schema::table(\\App\\User::TABLE, function (Blueprint \$table) { \$table->rename('users'); });",
        ];
    }

    #[DataProvider('editsChangingTheColumns')]
    #[Test]
    public function it_changes_the_value_of_a_table_when_its_columns_change(string $before, string $after): void
    {
        $this->writeMigration('2020_01_01_000000_users.php', $before);

        $value = $this->valueOf('users');
        $all   = $this->valueOf('');

        $this->writeMigration('2020_01_01_000000_users.php', $after);

        self::assertNotSame($value, $this->valueOf('users'));
        self::assertNotSame($all, $this->valueOf(''));
    }

    #[Test]
    public function it_notices_a_changed_table_constant_in_another_migration_file(): void
    {
        $file = $this->directory . '/migrations/Tables.php';
        file_put_contents($file, "<?php class Tables { public const USERS = 'users'; }");
        $this->writeMigration('2020_01_01_000000_users.php', 'Schema::create(Tables::USERS, fn (Blueprint $table) => $table->id());');

        $users    = $this->valueOf('users');
        $accounts = $this->valueOf('accounts');

        file_put_contents($file, "<?php class Tables { public const USERS = 'accounts'; }");

        self::assertNotSame($users, $this->valueOf('users'));
        self::assertNotSame($accounts, $this->valueOf('accounts'));
    }

    #[Test]
    public function it_ignores_the_down_method(): void
    {
        $this->writeMigration('2020_01_01_000000_users.php', "Schema::create('users', fn (Blueprint \$table) => \$table->id());");

        $value = $this->valueOf('users');

        $this->writeMigration('2020_01_01_000000_users.php', "Schema::create('users', fn (Blueprint \$table) => \$table->id());", "Schema::drop('users');");

        self::assertSame($value, $this->valueOf('users'));
    }

    #[Test]
    public function it_changes_the_value_of_a_table_when_its_schema_dump_changes(): void
    {
        mkdir($this->directory . '/schema');
        file_put_contents($this->directory . '/schema/mysql.sql', 'CREATE TABLE `users` (`id` int NOT NULL); CREATE TABLE `posts` (`id` int NOT NULL);');

        $users = $this->valueOf('users');
        $posts = $this->valueOf('posts');

        file_put_contents($this->directory . '/schema/mysql.sql', 'CREATE TABLE `users` (`id` int NULL); CREATE TABLE `posts` (`id` int NOT NULL);');

        self::assertNotSame($users, $this->valueOf('users'));
        self::assertSame($posts, $this->valueOf('posts'));
    }

    #[Test]
    public function it_does_not_need_the_models_the_migrations_name(): void
    {
        // Reading the columns calls getTable(), which can need the application. It is not booted when the result cache is restored.
        $this->writeMigration('2020_01_01_000000_posts.php', sprintf(
            "Schema::create('posts', fn (Blueprint \$table) => \$table->foreignIdFor(\\%s::class));",
            ModelNeedingApplication::class,
        ));

        self::assertNotSame($this->valueOf('users'), $this->valueOf('posts'));
    }

    #[Test]
    public function it_reads_a_directory_that_starts_matching_a_glob(): void
    {
        $key = SchemaTableResultCacheValueExtension::createKey('users', [$this->directory . '/modules/*/migrations'], []);

        $before = $this->createExtension()->getValue($key);

        mkdir($this->directory . '/modules/users/migrations', 0777, true);
        $this->writeMigration('2020_01_01_000000_create_users_table.php', "Schema::create('users', fn (Blueprint \$table) => \$table->id());", directory: 'modules/users/migrations');

        try {
            self::assertNotSame($before, $this->createExtension()->getValue($key));
        } finally {
            unlink($this->directory . '/modules/users/migrations/2020_01_01_000000_create_users_table.php');
            rmdir($this->directory . '/modules/users/migrations');
            rmdir($this->directory . '/modules/users');
            rmdir($this->directory . '/modules');
        }
    }

    #[Test]
    public function it_stores_the_paths_in_the_working_directory_relative_to_it(): void
    {
        $extension = $this->createExtension();
        $key       = SchemaTableResultCacheValueExtension::createKey(
            'users',
            [$this->directory . '/migrations', '/elsewhere/migrations'],
            [$this->directory . '/schema'],
        );

        $storedKey = $extension->keyToResultCache($key);

        self::assertSame(
            SchemaTableResultCacheValueExtension::createKey('users', ['migrations', '/elsewhere/migrations'], ['schema']),
            $storedKey,
        );
        self::assertSame($key, $extension->keyFromResultCache($storedKey));
    }

    private function valueOf(string $table): string
    {
        // Each value is computed by a new extension, as a new PHPStan process would
        return $this->createExtension()->getValue(SchemaTableResultCacheValueExtension::createKey(
            $table,
            [$this->directory . '/migrations'],
            [$this->directory . '/schema'],
        ));
    }

    private function createExtension(): SchemaTableResultCacheValueExtension
    {
        $container  = self::getContainer();
        $fileHelper = new FileHelper($this->directory);

        return new SchemaTableResultCacheValueExtension(
            $container->getByType(MigrationHelper::class),
            $container->getByType(SquashedMigrationHelper::class),
            $container->getByType(SchemaFingerprinter::class),
            $fileHelper,
            $this->directory,
        );
    }

    private function writeMigration(string $fileName, string $up, string $down = '', string $directory = 'migrations'): void
    {
        $path = $this->directory . '/' . $directory . '/' . $fileName;
        file_put_contents($path, sprintf(
            <<<'MIGRATION'
                <?php

                use Illuminate\Database\Migrations\Migration;
                use Illuminate\Database\Schema\Blueprint;
                use Illuminate\Support\Facades\DB;
                use Illuminate\Support\Facades\Schema;

                return new class extends Migration
                {
                    public function up(): void
                    {
                        %s
                    }

                    public function down(): void
                    {
                        %s
                    }
                };
                MIGRATION,
            $up,
            $down,
        ));

        // PHPStan's CachedParser reuses the source when both mtime and size match. Reordering preserves size.
        touch($path, ++$this->migrationTime);
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [TestConfig::DEFAULT];
    }
}
