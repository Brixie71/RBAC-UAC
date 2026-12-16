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
        Schema::create('user_level_permissions', function (Blueprint $table) {
            $table->id('permission_id');
            $table->integer('user_level_id');
            $table->string('table_name', 191)->nullable();
            $table->integer('permission')->default(0);
            $table->timestamps();

            $table->foreign('user_level_id')
                ->references('user_level_id')
                ->on('user_levels')
                ->cascadeOnDelete();
            $table->unique(['user_level_id', 'table_name']);
            $table->index('table_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_level_permissions');
    }
};
