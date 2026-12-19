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
        Schema::create('service_client_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('oauth_client_id');
            $table->string('permission');
            $table->timestamps();

            $table->unique(['oauth_client_id', 'permission']);
            $table->foreign('oauth_client_id')
                ->references('id')
                ->on('oauth_clients')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_client_permissions');
    }

    /**
     * Keep the table on Passport's connection so its foreign key stays valid.
     */
    public function getConnection(): ?string
    {
        return $this->connection ?? config('passport.connection');
    }
};
