<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
        });

        $creators = DB::table('user_invitations')
            ->whereNotNull('user_id')
            ->whereNotNull('created_by')
            ->orderBy('id')
            ->get(['user_id', 'created_by']);

        $latestCreators = [];

        foreach ($creators as $creator) {
            $latestCreators[(int) $creator->user_id] = (int) $creator->created_by;
        }

        foreach ($latestCreators as $userId => $creatorId) {
            DB::table('users')
                ->where('id', $userId)
                ->whereNull('added_by')
                ->update(['added_by' => $creatorId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['added_by']);
            $table->dropColumn('added_by');
        });
    }
};
