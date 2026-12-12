<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The teams leaderboard and team search both ORDER BY rating; without an
     * index every request sorts the whole table.
     */
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->index('rating');
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropIndex(['rating']);
        });
    }
};
