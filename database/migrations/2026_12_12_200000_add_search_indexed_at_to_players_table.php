<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the player was last pushed to the search index (null = not in it).
     * Only the top-rated players fit in the Algolia plan, so membership
     * changes over time and has to be tracked per row.
     */
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->timestamp('search_indexed_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropIndex(['search_indexed_at']);
            $table->dropColumn('search_indexed_at');
        });
    }
};
