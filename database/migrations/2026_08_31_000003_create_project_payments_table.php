<?php
// database/migrations/2026_08_31_000003_create_project_payments_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreignId('project_invoice_id')
                ->nullable()
                ->constrained('project_invoices')
                ->onDelete('set null')
                ->onUpdate('cascade');

            // Payment Details
            $table->decimal('amount', 15, 2);
            $table->date('payment_date');
            $table->enum('payment_type', ['income', 'expense'])->default('income');
            $table->enum('payment_mode', ['cash', 'bank', 'cheque', 'online', 'other']);
            $table->string('reference_no')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('cheque_no')->nullable();

            // Additional Details
            $table->text('description')->nullable();
            $table->text('remarks')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('project_id');
            $table->index('payment_date');
            $table->index('payment_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_payments');
    }
};
