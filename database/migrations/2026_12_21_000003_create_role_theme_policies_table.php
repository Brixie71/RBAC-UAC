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
        Schema::create('role_theme_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->unique()->constrained('user_roles', 'role_id')->cascadeOnDelete();
            $table->boolean('allow_customization')->nullable();
            $table->string('forced_theme', 10)->nullable();
            $table->json('allowed_accents')->nullable();
            $table->unsignedSmallInteger('font_size_min')->nullable();
            $table->unsignedSmallInteger('font_size_max')->nullable();
            $table->string('default_theme', 10)->nullable();
            $table->json('menu_items')->nullable();
            $table->json('dashboard_widgets')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_theme_policies');
    }
};
