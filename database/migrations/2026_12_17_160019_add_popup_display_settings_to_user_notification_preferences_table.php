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
        Schema::table('user_notification_preferences', function (Blueprint $table) {
            $table->boolean('notification_popup_enabled')->default(true);
            $table->unsignedSmallInteger('notification_popup_stack_size')->default(3);
            $table->string('notification_sound', 32)->default('chime');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_notification_preferences', function (Blueprint $table) {
            $table->dropColumn([
                'notification_popup_enabled',
                'notification_popup_stack_size',
                'notification_sound',
            ]);
        });
    }
};
