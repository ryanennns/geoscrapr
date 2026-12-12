<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remembers when each search index was last synced so `search:sync` can
     * do a full import the first time and incremental updates afterwards.
     * (Kept in the database because the cache is flushed daily.)
     */
    public function up(): void
    {
        Schema::create('search_index_syncs', function (Blueprint $table) {
            $table->string('index')->primary();
            $table->timestamp('synced_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_index_syncs');
    }
};
