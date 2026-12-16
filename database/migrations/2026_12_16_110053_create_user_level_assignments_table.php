<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_level_assignments', function (Blueprint $table) {
            $table->id('assignment_id');
            $table->unsignedBigInteger('system_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->integer('user_level_id');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('system_id')
                ->references('system_id')
                ->on('systems')
                ->cascadeOnDelete();
            $table->foreign('user_level_id')
                ->references('user_level_id')
                ->on('user_levels')
                ->cascadeOnDelete();
            $table->unique(['user_id', 'user_level_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_level_assignments');
    }
};
