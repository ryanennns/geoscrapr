<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_INDEX = 'rating_changes_rateable_type_rateable_id_index';

    private const NEW_INDEX = 'rating_changes_rateable_created_at_index';

    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS ' . self::NEW_INDEX
                . ' ON rating_changes (rateable_type, rateable_id, created_at)');
            DB::statement('DROP INDEX CONCURRENTLY IF EXISTS ' . self::OLD_INDEX);

            return;
        }

        Schema::table('rating_changes', function (Blueprint $table) {
            $table->index(['rateable_type', 'rateable_id', 'created_at'], self::NEW_INDEX);
            $table->dropIndex(self::OLD_INDEX);
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS ' . self::OLD_INDEX
                . ' ON rating_changes (rateable_type, rateable_id)');
            DB::statement('DROP INDEX CONCURRENTLY IF EXISTS ' . self::NEW_INDEX);

            return;
        }

        Schema::table('rating_changes', function (Blueprint $table) {
            $table->index(['rateable_type', 'rateable_id'], self::OLD_INDEX);
            $table->dropIndex(self::NEW_INDEX);
        });
    }
};
