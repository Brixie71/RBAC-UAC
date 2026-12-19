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
        Schema::create('email_verification_requests', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('purpose', 30);
            $table->string('email', 255);

            $table->string('token_hash', 64)->unique();
            $table->string('state', 20)->default('issued');

            $table->timestamp('expires_at');
            $table->timestamp('issued_at')->nullable();
            $table->string('requested_ip', 45)->nullable();
            $table->unsignedSmallInteger('failed_attempts')->default(0);

            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('invalidated_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'issued_at']);
            $table->index(['requested_ip', 'issued_at']);
        });

        DB::statement(
            "CREATE UNIQUE INDEX email_verification_requests_outstanding_unique
                ON email_verification_requests (user_id, purpose)
                WHERE state = 'issued'",
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_verification_requests');
    }
};
