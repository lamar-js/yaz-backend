<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Details the Figma screens show: backdrop, year, rating, age rating, cast, director,
     * language, tags, featured flag; episodes get seasons, description, duration and a thumbnail.
     */
    public function up(): void
    {
        // Order of the genre chips on the home screen.
        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedSmallInteger('position')->default(0);
        });

        foreach (['series', 'movies'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('backdrop')->nullable();
                $table->unsignedSmallInteger('year')->nullable();
                $table->decimal('rating', 3, 1)->nullable();
                $table->string('age_rating', 8)->nullable();
                $table->string('cast')->nullable();
                $table->string('director')->nullable();
                $table->string('language')->nullable();
                $table->json('tags')->nullable();
                $table->boolean('is_featured')->default(false);
            });
        }

        Schema::table('movies', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_minutes')->nullable();
        });

        Schema::table('episodes', function (Blueprint $table) {
            $table->unsignedTinyInteger('season_number')->default(1);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('thumbnail')->nullable();
        });

        // Episode numbers restart every season.
        Schema::table('episodes', function (Blueprint $table) {
            $table->unique(['series_id', 'season_number', 'episode_number']);
        });
        Schema::table('episodes', function (Blueprint $table) {
            $table->dropUnique(['series_id', 'episode_number']);
        });
    }

    /**
     * Note: restoring the old (series, episode_number) unique index fails if two seasons share an episode number.
     */
    public function down(): void
    {
        Schema::table('episodes', function (Blueprint $table) {
            $table->unique(['series_id', 'episode_number']);
        });
        Schema::table('episodes', function (Blueprint $table) {
            $table->dropUnique(['series_id', 'season_number', 'episode_number']);
        });
        Schema::table('episodes', function (Blueprint $table) {
            $table->dropColumn(['season_number', 'description', 'duration_minutes', 'thumbnail']);
        });

        Schema::table('movies', function (Blueprint $table) {
            $table->dropColumn('duration_minutes');
        });

        foreach (['series', 'movies'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['backdrop', 'year', 'rating', 'age_rating', 'cast', 'director', 'language', 'tags', 'is_featured']);
            });
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};
