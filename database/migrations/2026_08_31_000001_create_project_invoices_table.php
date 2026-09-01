<?php
// database/migrations/2026_08_31_000001_create_project_invoices_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Invoice Details
            $table->string('invoice_no')->unique();
            $table->date('invoice_date');
            $table->decimal('invoice_amount', 15, 2);
            $table->decimal('received_amount', 15, 2)->default(0);
            $table->decimal('pending_amount', 15, 2)->default(0);
            $table->string('invoice_file')->nullable();

            // Payment Details
            $table->enum('payment_status', ['paid', 'partial', 'unpaid'])->default('unpaid');
            $table->date('payment_date')->nullable();
            $table->enum('payment_mode', ['cash', 'bank', 'cheque', 'online', 'other'])->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('cheque_no')->nullable();

            // Additional Details
            $table->text('description')->nullable();
            $table->text('remarks')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Indexes for better performance
            $table->index('project_id');
            $table->index('invoice_no');
            $table->index('payment_status');
            $table->index('invoice_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_invoices');
    }
};
