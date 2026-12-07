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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            // Links notification to a specific user
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Notification content
            $table->string('title');
            $table->text('message');

            // Optional URL to redirect when clicked
            $table->string('url')->nullable();

            // Read status (false = unread/red dot)
            $table->boolean('is_read')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
