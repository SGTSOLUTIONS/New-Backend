<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_leaves', function (Blueprint $table) {
            $table->string('from_day_duration', 20)
                ->default('full_day')
                ->after('from_date');

            $table->string('to_day_duration', 20)
                ->default('full_day')
                ->after('to_date');
        });
    }

    public function down(): void
    {
        Schema::table('employee_leaves', function (Blueprint $table) {
            $table->dropColumn([
                'from_day_duration',
                'to_day_duration',
            ]);
        });
    }
};
