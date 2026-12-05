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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // This links the log to the user who did the action
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // The short title of the action (e.g., "Logged In")
            $table->string('action');

            // The detailed description (e.g., "Admin logged into the portal.")
            $table->text('description')->nullable();

            // The IP address of the user
            $table->string('ip_address')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
