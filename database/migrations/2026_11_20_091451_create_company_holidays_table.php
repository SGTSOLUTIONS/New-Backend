
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('company_holidays', function (Blueprint $table) {
            $table->id();

            $table->string('holiday_name');
            $table->date('holiday_date');

            $table->string('holiday_type')
                ->default('public');

            $table->text('description')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique('holiday_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_holidays');
    }
};
