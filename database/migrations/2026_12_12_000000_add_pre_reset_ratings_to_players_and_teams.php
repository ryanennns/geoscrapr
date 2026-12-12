<?php

use App\Services\PreResetRatings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->integer('pre_reset_rating')->nullable()->index();
            $table->integer('pre_reset_moving_rating')->nullable()->index();
            $table->integer('pre_reset_no_move_rating')->nullable()->index();
            $table->integer('pre_reset_nmpz_rating')->nullable()->index();
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->integer('pre_reset_rating')->nullable()->index();
        });

        // The pre-reset history is frozen, so populate it once here.
        PreResetRatings::backfill();
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropIndex(['pre_reset_rating']);
            $table->dropIndex(['pre_reset_moving_rating']);
            $table->dropIndex(['pre_reset_no_move_rating']);
            $table->dropIndex(['pre_reset_nmpz_rating']);
            $table->dropColumn([
                'pre_reset_rating',
                'pre_reset_moving_rating',
                'pre_reset_no_move_rating',
                'pre_reset_nmpz_rating',
            ]);
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->dropIndex(['pre_reset_rating']);
            $table->dropColumn('pre_reset_rating');
        });
    }
};
