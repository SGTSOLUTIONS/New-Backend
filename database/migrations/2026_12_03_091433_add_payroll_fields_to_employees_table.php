<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('uan_number', 20)->nullable()->after('employee_code');
            $table->string('esi_number', 20)->nullable()->after('uan_number');
            $table->string('bank_name', 100)->nullable()->after('esi_number');
            $table->string('account_number', 30)->nullable()->after('bank_name');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'uan_number',
                'esi_number',
                'bank_name',
                'account_number',
            ]);
        });
    }
};
