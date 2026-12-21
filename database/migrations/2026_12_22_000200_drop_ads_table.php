<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * «الإعلانات» are episode promos (episodes.trailer_video_id), not commercials: the commercials table goes,
 * with any plays, list items and watch progress that pointed at it.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('plays')->where('playable_type', 'ad')->delete();
        DB::table('list_items')->where('listable_type', 'ad')->delete();
        DB::table('watch_progress')->where('watchable_type', 'ad')->delete();

        Schema::dropIfExists('ads');
    }

    public function down(): void
    {
        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category');
            $table->string('thumbnail')->nullable();
            $table->string('youtube_video_id');
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });
    }
};
