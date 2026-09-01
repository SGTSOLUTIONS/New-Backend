<?php
// database/migrations/2026_08_31_000002_create_project_expenses_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Expense Details
            $table->string('expense_category');
            $table->date('expense_date');
            $table->decimal('expense_amount', 15, 2);
            $table->string('expense_type')->nullable(); // direct, indirect, overhead

            // Vendor/Bill Details
            $table->string('vendor_name')->nullable();
            $table->string('bill_no')->nullable();
            $table->date('bill_date')->nullable();
            $table->string('bill_file')->nullable();

            // Payment Details
            $table->enum('payment_status', ['paid', 'partial', 'unpaid'])->default('unpaid');
            $table->date('payment_date')->nullable();
            $table->enum('payment_mode', ['cash', 'bank', 'cheque', 'online', 'other'])->nullable();
            $table->string('payment_reference')->nullable();

            // Additional Details
            $table->text('description')->nullable();
            $table->text('remarks')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Indexes
            $table->index('project_id');
            $table->index('expense_category');
            $table->index('expense_date');
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_expenses');
    }
};
