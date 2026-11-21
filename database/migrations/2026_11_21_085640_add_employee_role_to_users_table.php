<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('admin', 'leader', 'employee')
            NOT NULL DEFAULT 'leader'
        ");
    }

    public function down(): void
    {
        // Convert employee roles before removing the enum value
        DB::table('users')
            ->where('role', 'employee')
            ->update(['role' => 'leader']);

        DB::statement("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('admin', 'leader')
            NOT NULL DEFAULT 'leader'
        ");
    }
};
