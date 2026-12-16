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
        Schema::create('user_level_module', function (Blueprint $table) {
            $table->id('module_id');
            $table->string('module_name', 100);
            $table->unsignedBigInteger('system_id');
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->foreign('system_id')
                ->references('system_id')
                ->on('systems')
                ->cascadeOnDelete();
            $table->unique(['module_name', 'system_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_level_module');
    }
};
