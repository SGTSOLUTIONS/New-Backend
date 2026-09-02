<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_code', 'project_name', 'project_profile', 'description',
        'client_name', 'department', 'location',
        'total_amount', 'total_income', 'total_expense', 'balance_amount',
        'work_order_no', 'work_order_date', 'work_order_amount', 'work_order_file',
        'pre_invoice_no', 'pre_invoice_date', 'pre_invoice_amount', 'pre_invoice_file',
        'start_date', 'expected_end_date', 'actual_end_date',
        'work_completed_percentage', 'work_completed_details',
        'status', 'remarks'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'total_income' => 'decimal:2',
        'total_expense' => 'decimal:2',
        'balance_amount' => 'decimal:2',
        'work_order_amount' => 'decimal:2',
        'pre_invoice_amount' => 'decimal:2',
        'work_completed_percentage' => 'decimal:2',
        'work_order_date' => 'date',
        'pre_invoice_date' => 'date',
        'start_date' => 'date',
        'expected_end_date' => 'date',
        'actual_end_date' => 'date',
    ];

    // Relationships
    public function incomes()
    {
        return $this->hasMany(ProjectIncome::class);
    }

    public function expenses()
    {
        return $this->hasMany(ProjectExpense::class);
    }

    // Helper methods - FIX: This is the correct method name
    public function calculateTotalIncome()
    {
        return $this->incomes()->sum('amount');
    }

    public function calculateTotalExpense()
    {
        return $this->expenses()->sum('amount');
    }

    public function calculateBalance()
    {
        return $this->total_amount - $this->calculateTotalExpense();
    }

    // Update project financials - FIX: This is the correct method name
    public function updateFinancials()
    {
        $this->total_income = $this->calculateTotalIncome();
        $this->total_expense = $this->calculateTotalExpense();
        $this->balance_amount = $this->total_amount - $this->total_expense;
        $this->save();

        return $this;
    }
}
