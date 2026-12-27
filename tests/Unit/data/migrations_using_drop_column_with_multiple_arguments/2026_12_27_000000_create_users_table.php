<?php

declare(strict_types=1);

namespace Tests\Unit\MigrationsUsingDropColumnWithMultipleArguments;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    public function up(): void
    {
        Schema::create('users', static function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('country');
            $table->string('city');
        });

        Schema::table('users', static function (Blueprint $table) {
            $table->dropColumn('country', 'city');
        });
    }
}
