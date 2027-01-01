<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use function PHPStan\Testing\assertType;

class GeneralizedInputTypesCommand extends Command
{
    protected $signature = 'generalized-input-types {user} {name?} {ids?*} {--user-id=} {--format=pdf} {--tag=*} {--force}';

    protected $description = 'Dummy command used to test generalized console input types.';

    public function handle(): int
    {
        assertType('bool|float|int|string', $this->argument('user'));
        assertType('bool|float|int|string|null', $this->argument('name'));
        assertType('array<int, bool|float|int|string>', $this->argument('ids'));
        assertType('array{command: bool|float|int|string, user: bool|float|int|string, name: bool|float|int|string|null, ids: array<int, bool|float|int|string>}', $this->arguments());

        assertType('bool|float|int|string|null', $this->option('user-id'));
        assertType('bool|float|int|string|null', $this->option('format'));
        assertType('array<int, bool|float|int|string|null>', $this->option('tag'));
        assertType('bool', $this->option('force'));

        $userId = $this->option('user-id');

        if ($userId !== null) {
            if (! is_string($userId) || ! ctype_digit($userId)) {
                return self::FAILURE;
            }

            assertType('numeric-string', $userId);
        }

        return self::SUCCESS;
    }
}
