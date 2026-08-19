<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $table = 'projects';

    protected $fillable = [
        // Basic Project Details
        'project_code',
        'project_name',
        'project_profile',
        'description',
        'client_name',
        'department',
        'location',

        // Financial Details
        'total_amount',
        'total_income',
        'total_expense',
        'balance_amount',

        // Work Order
        'work_order_no',
        'work_order_date',
        'work_order_amount',
        'work_order_file',

        // Invoice Details
        'pre_invoice_no',
        'pre_invoice_date',
        'pre_invoice_amount',
        'pre_invoice_file',

        // Project Dates
        'start_date',
        'expected_end_date',
        'actual_end_date',

        // Work Progress
        'work_completed_percentage',
        'work_completed_details',

        // Project Status
        'status',

        // Additional Information
        'remarks',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'total_income' => 'decimal:2',
        'total_expense' => 'decimal:2',
        'balance_amount' => 'decimal:2',

        'work_order_amount' => 'decimal:2',
        'pre_invoice_amount' => 'decimal:2',

        'work_order_date' => 'date',
        'pre_invoice_date' => 'date',

        'start_date' => 'date',
        'expected_end_date' => 'date',
        'actual_end_date' => 'date',

        'work_completed_percentage' => 'decimal:2',
    ];
}
