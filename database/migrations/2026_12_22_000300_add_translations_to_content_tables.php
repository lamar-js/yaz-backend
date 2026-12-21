<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The site's English version: each title keeps its Arabic text in its own columns and other languages in
 * `translations` (e.g. {"en": {"title": "Dry Summer", "description": "…"}}).
 */
return new class extends Migration
{
    private const TABLES = ['categories', 'series', 'episodes', 'movies'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->json('translations')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('translations');
            });
        }
    }
};
