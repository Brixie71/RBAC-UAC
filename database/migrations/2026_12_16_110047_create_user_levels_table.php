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
        Schema::create('user_levels', function (Blueprint $table) {
            $table->integer('user_level_id')->primary();
            $table->string('level_name', 50);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('system_id')->nullable();
            $table->unsignedBigInteger('module_id')->nullable();
            $table->timestamps();

            $table->foreign('system_id')
                ->references('system_id')
                ->on('systems')
                ->cascadeOnDelete();
            $table->foreign('module_id')
                ->references('module_id')
                ->on('user_level_module')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_levels');
    }
};
