<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "قائمتي": the series, movies and ads an account saved.
     */
    public function up(): void
    {
        Schema::create('list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('listable');
            $table->timestamps();

            $table->unique(['user_id', 'listable_type', 'listable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('list_items');
    }
};
