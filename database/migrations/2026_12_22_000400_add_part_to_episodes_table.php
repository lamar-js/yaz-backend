<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A lesson can be split into parts (lesson 3, part 1 and part 2). 0 means the lesson is whole.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('episodes', function (Blueprint $table) {
            $table->unsignedTinyInteger('part')->default(0)->after('episode_number');
        });

        // Add the new index before dropping the old one: MySQL keeps the series foreign key on one of them.
        Schema::table('episodes', function (Blueprint $table) {
            $table->unique(['series_id', 'season_number', 'episode_number', 'part']);
        });
        Schema::table('episodes', function (Blueprint $table) {
            $table->dropUnique(['series_id', 'season_number', 'episode_number']);
        });
    }

    /**
     * Note: restoring the old index fails while a lesson has two parts.
     */
    public function down(): void
    {
        Schema::table('episodes', function (Blueprint $table) {
            $table->unique(['series_id', 'season_number', 'episode_number']);
        });
        Schema::table('episodes', function (Blueprint $table) {
            $table->dropUnique(['series_id', 'season_number', 'episode_number', 'part']);
        });
        Schema::table('episodes', function (Blueprint $table) {
            $table->dropColumn('part');
        });
    }
};
