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
        Schema::create('user_invitations', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('invited_email', 255)->nullable();
            $table->string('token_hash', 64)->nullable()->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('method', 30)->default('invitation_link');
            $table->string('acceptance_flow', 30)->default('password_setup_only');
            $table->unsignedInteger('credential_generation')->default(1);
            $table->string('recovery_code_hash', 64)->nullable();
            $table->timestamp('recovery_code_expires_at')->nullable();
            $table->unsignedSmallInteger('recovery_attempts')->default(0);
            $table->timestamp('recovery_locked_until')->nullable();
            $table->unsignedSmallInteger('sent_count')->default(0);
            $table->timestamp('last_sent_at')->nullable();
            $table->string('cancelled_reason', 255)->nullable();

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('expired_notified_at')->nullable();

            $table->timestamps();

            $table->index(['invited_email', 'cancelled_reason']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_invitations');
    }
};
