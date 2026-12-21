<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Episodes get an air date; the promo (trailer_video_id) is published before it,
     * and the episode video may not exist yet, so youtube_video_id becomes nullable.
     */
    public function up(): void
    {
        Schema::table('episodes', function (Blueprint $table) {
            $table->dateTime('air_date')->nullable();
            $table->string('youtube_video_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Upcoming episodes have no video yet; the old schema requires one.
        DB::table('episodes')->whereNull('youtube_video_id')->update(['youtube_video_id' => '']);

        Schema::table('episodes', function (Blueprint $table) {
            $table->string('youtube_video_id')->nullable(false)->change();
        });

        Schema::table('episodes', function (Blueprint $table) {
            $table->dropColumn('air_date');
        });
    }
};
