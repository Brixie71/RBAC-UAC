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
        Schema::create('user_role_levels', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->integer('user_level_id');

            $table->primary(['role_id', 'user_level_id']);
            $table->foreign('role_id')
                ->references('role_id')
                ->on('user_roles')
                ->cascadeOnDelete();
            $table->foreign('user_level_id')
                ->references('user_level_id')
                ->on('user_levels')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_role_levels');
    }
};
