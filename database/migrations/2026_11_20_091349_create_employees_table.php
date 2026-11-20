
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('employee_code', 30)->unique();

            $table->date('date_of_birth')->nullable();
            $table->string('gender', 30)->nullable();

            $table->string('department')->nullable();
            $table->string('designation')->nullable();

            $table->date('joining_date')->nullable();

            $table->string('employment_status')
                ->default('active');

            $table->string('emergency_contact')->nullable();
            $table->string('emergency_contact_name')->nullable();

            $table->text('permanent_address')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
