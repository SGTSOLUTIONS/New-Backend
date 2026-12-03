<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_payslips', function (Blueprint $table) {
            $table->decimal('working_days', 4, 1)->nullable()->after('year');
            $table->decimal('lop_days', 4, 1)->nullable()->after('working_days');
            $table->date('paid_date')->nullable()->after('lop_days');

            $table->string('file_name')->nullable()->after('file_path');

            $table->string('status', 20)
                ->default('pending')
                ->after('file_name')
                ->comment('pending | generated | paid');
        });
    }

    public function down(): void
    {
        Schema::table('employee_payslips', function (Blueprint $table) {
            $table->dropColumn([
                'working_days',
                'lop_days',
                'paid_date',
                'file_name',
                'status',
            ]);
        });
    }
};
