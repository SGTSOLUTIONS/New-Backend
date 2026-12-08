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
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();

            // The Boss/Admin who posted it
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Announcement content
            $table->string('title');
            $table->text('message');

            // Priority level (normal, high, urgent)
            $table->string('priority')->default('normal');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
