<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');

            // Expense Details
            $table->string('expense_title')->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->date('expense_date')->nullable();

            // Category
            $table->string('category')->nullable(); // material, labor, equipment, travel, other
            $table->string('sub_category')->nullable();

            // Vendor Details
            $table->string('vendor_name')->nullable();
            $table->string('vendor_contact')->nullable();

            // Invoice/Bill Details
            $table->string('bill_no')->nullable();
            $table->date('bill_date')->nullable();
            $table->string('bill_file')->nullable();

            // Payment Details
            $table->enum('payment_status', ['pending', 'paid', 'partial'])->default('pending');
            $table->date('payment_date')->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('payment_mode')->nullable(); // bank_transfer, cash, cheque, etc.

            // Additional
            $table->text('remarks')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('project_id');
            $table->index('expense_date');
            $table->index('category');
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_expenses');
    }
};
