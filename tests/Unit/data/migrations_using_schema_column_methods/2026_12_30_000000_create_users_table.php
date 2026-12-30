<?php

declare(strict_types=1);

namespace Tests\Unit\MigrationsUsingSchemaColumnMethods;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    public const TABLE = 'users';

    public const CITY_COLUMN = 'city';

    public function up(): void
    {
        Schema::create('users', static function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('country');
            $table->string('city');
            $table->string('street');
            $table->string('zip');
            $table->string('phone');
            $table->string('token');
        });

        Schema::dropColumns('users', 'country');
        Schema::dropColumns(CreateUsersTable::TABLE, [CreateUsersTable::CITY_COLUMN, 'street']);
        Schema::connection('mysql')->dropColumns('users', ['zip']);

        Schema::whenTableHasColumn('users', 'phone', static function (Blueprint $table) {
            $table->dropColumn('phone');
        });

        Schema::whenTableDoesntHaveColumn('users', 'nickname', static function (Blueprint $table) {
            $table->string('nickname')->nullable();
        });

        Schema::whenTableDoesntHaveColumn('users', 'age', static fn (Blueprint $table) => $table->unsignedInteger('age'));

        Schema::whenTableDoesntHaveIndex('users', ['email'], static function (Blueprint $table) {
            $table->string('email')->unique();
        });

        Schema::whenTableHasIndex('users', 'users_token_index', static function (Blueprint $table) {
            $table->dropIndex('users_token_index');
            $table->dropColumn('token');
        });
    }
}
