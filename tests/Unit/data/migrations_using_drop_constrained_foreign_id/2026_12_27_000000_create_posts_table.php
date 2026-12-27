<?php

declare(strict_types=1);

namespace Tests\Unit\MigrationsUsingDropConstrainedForeignId;

use App\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePostsTable extends Migration
{
    public const REVIEWER_COLUMN = 'reviewer_id';

    public function up(): void
    {
        Schema::create('posts', static function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('category_id')->constrained();
            $table->foreignIdFor(User::class)->constrained();
            $table->foreignIdFor(User::class, 'editor_id')->constrained('users');
            $table->foreignId('reviewer_id')->constrained('users');
        });

        Schema::create('comments', static function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class)->constrained();
        });

        Schema::table('posts', static function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropConstrainedForeignIdFor(User::class, 'editor_id');
            $table->dropConstrainedForeignIdFor(User::class, CreatePostsTable::REVIEWER_COLUMN);
        });

        Schema::table('comments', static function (Blueprint $table) {
            $table->dropConstrainedForeignIdFor(User::class);
        });
    }
}
