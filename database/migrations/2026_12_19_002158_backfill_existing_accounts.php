<?php

use App\Services\Auth\LegacyAccountBackfill;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        LegacyAccountBackfill::run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Backfilled account state is intentionally not reversed: dropping the
        // lifecycle tables/columns already discards the derived data.
    }
};
