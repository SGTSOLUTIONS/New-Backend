<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('projects', function (Blueprint $table) {
        $table->id();

        // Basic Project Details
        $table->string('project_code')->nullable()->unique();
        $table->string('project_name');
        $table->string('project_profile');
        $table->text('description')->nullable();
        $table->string('client_name')->nullable();
        $table->string('department')->nullable();
        $table->string('location')->nullable();

        // Financial Details
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->decimal('total_income', 15, 2)->default(0);
        $table->decimal('total_expense', 15, 2)->default(0);
        $table->decimal('balance_amount', 15, 2)->default(0);

        // Work Order
        $table->string('work_order_no')->nullable();
        $table->date('work_order_date')->nullable();
        $table->decimal('work_order_amount', 15, 2)->default(0);
        $table->string('work_order_file')->nullable();

        // Invoice Details
        $table->string('pre_invoice_no')->nullable();
        $table->date('pre_invoice_date')->nullable();
        $table->decimal('pre_invoice_amount', 15, 2)->default(0);
        $table->string('pre_invoice_file')->nullable();

        // Project Dates
        $table->date('start_date')->nullable();
        $table->date('expected_end_date')->nullable();
        $table->date('actual_end_date')->nullable();

        // Work Progress
        $table->decimal('work_completed_percentage', 5, 2)->default(0);
        $table->text('work_completed_details')->nullable();

        // Project Status
        $table->enum('status', [
            'pending',
            'in_progress',
            'completed',
            'on_hold',
            'cancelled'
        ])->default('pending');

        // Additional Information
        $table->text('remarks')->nullable();

        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
