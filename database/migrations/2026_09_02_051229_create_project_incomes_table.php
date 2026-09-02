<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');

            // Income Details
            $table->string('income_title');
            $table->text('description')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->date('income_date')->nullable();

            // Invoice Details
            $table->string('invoice_no')->nullable();
            $table->date('invoice_date')->nullable();
            $table->string('invoice_file')->nullable();

            // Payment Details
            $table->enum('payment_status', ['pending', 'paid', 'partial', 'overdue'])->default('pending');
            $table->date('payment_date')->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('payment_mode')->nullable(); // bank_transfer, cash, cheque, etc.

            // Client Details
            $table->string('received_from')->nullable();

            // Additional
            $table->text('remarks')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('project_id');
            $table->index('income_date');
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_incomes');
    }
};
