<?php

declare(strict_types=1);

namespace Tests\Unit;

use Larastan\Larastan\Properties\MigrationCache;
use Larastan\Larastan\Properties\MigrationHelper;
use Larastan\Larastan\Properties\SchemaTableResultCacheValueExtension;
use Larastan\Larastan\Properties\SquashedMigrationHelper;
use PHPStan\File\FileHelper;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

use function array_map;
use function file_put_contents;
use function glob;
use function implode;
use function is_dir;
use function mkdir;
use function rmdir;
use function sprintf;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

#[CoversClass(SchemaTableResultCacheValueExtension::class)]
class SchemaTableResultCacheValueExtensionTest extends PHPStanTestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/larastan_schema_tables_' . uniqid();

        mkdir($this->directory . '/migrations', 0777, true);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->directory . '/migrations/*') ?: []);
        rmdir($this->directory . '/migrations');

        if (is_dir($this->directory . '/schema')) {
            rmdir($this->directory . '/schema');
        }

        rmdir($this->directory);
    }

    #[Test]
    public function it_keeps_the_value_of_a_table_when_its_columns_stay_the_same(): void
    {
        $this->writeMigration('2020_01_01_000000_create_users_table.php', 'users', ["\$table->string('email');"]);
        $this->writeMigration('2020_01_01_000001_create_posts_table.php', 'posts', ["\$table->string('title');"]);

        $users = $this->valueOf('users');
        $posts = $this->valueOf('posts');
        $all   = $this->valueOf('');

        // A comment, an index and a new migration for another table
        $this->writeMigration('2020_01_01_000000_create_users_table.php', 'users', ['// The address the user signs in with', "\$table->string('email')->index();"]);
        $this->writeMigration('2020_01_01_000001_create_posts_table.php', 'posts', ["\$table->string('title');", "\$table->text('body');"]);

        self::assertSame($users, $this->valueOf('users'));
        self::assertNotSame($posts, $this->valueOf('posts'));
        self::assertNotSame($all, $this->valueOf(''));
    }

    #[Test]
    public function it_changes_the_value_of_a_table_when_a_column_changes(): void
    {
        $this->writeMigration('2020_01_01_000000_create_users_table.php', 'users', ["\$table->string('email');"]);

        $before = $this->valueOf('users');

        $this->writeMigration('2020_01_01_000000_create_users_table.php', 'users', ["\$table->string('email')->nullable();"]);

        self::assertNotSame($before, $this->valueOf('users'));
    }

    #[Test]
    public function it_changes_the_value_of_a_missing_table_when_a_migration_creates_it(): void
    {
        $before = $this->valueOf('users');

        $this->writeMigration('2020_01_01_000000_create_users_table.php', 'users', ["\$table->string('email');"]);

        self::assertNotSame($before, $this->valueOf('users'));
    }

    #[Test]
    public function it_reads_a_directory_that_starts_matching_a_glob(): void
    {
        $key = SchemaTableResultCacheValueExtension::createKey('users', [$this->directory . '/modules/*/migrations'], []);

        $before = $this->createExtension()->getValue($key);

        mkdir($this->directory . '/modules/users/migrations', 0777, true);
        $this->writeMigration('2020_01_01_000000_create_users_table.php', 'users', ["\$table->string('email');"], 'modules/users/migrations');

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
            new MigrationCache(sys_get_temp_dir(), false),
            $fileHelper,
            $this->directory,
        );
    }

    /** @param list<string> $statements */
    private function writeMigration(string $fileName, string $table, array $statements, string $directory = 'migrations'): void
    {
        file_put_contents($this->directory . '/' . $directory . '/' . $fileName, sprintf(
            <<<'MIGRATION'
                <?php

                use Illuminate\Database\Migrations\Migration;
                use Illuminate\Database\Schema\Blueprint;
                use Illuminate\Support\Facades\Schema;

                return new class extends Migration
                {
                    public function up(): void
                    {
                        Schema::create('%s', function (Blueprint $table) {
                            %s
                        });
                    }
                };
                MIGRATION,
            $table,
            implode("\n", $statements),
        ));
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../phpstan-tests.neon'];
    }
}
