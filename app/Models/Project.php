<?php
// app/Models/Project.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_code',
        'project_name',
        'project_profile',
        'description',
        'client_name',
        'department',
        'location',
        'total_amount',
        'total_income',
        'total_expense',
        'balance_amount',
        'work_order_no',
        'work_order_date',
        'work_order_amount',
        'work_order_file',
        'pre_invoice_no',
        'pre_invoice_date',
        'pre_invoice_amount',
        'pre_invoice_file',
        'start_date',
        'expected_end_date',
        'actual_end_date',
        'work_completed_percentage',
        'work_completed_details',
        'status',
        'remarks'
    ];

    protected $casts = [
        'work_order_date' => 'date',
        'pre_invoice_date' => 'date',
        'start_date' => 'date',
        'expected_end_date' => 'date',
        'actual_end_date' => 'date',
        'total_amount' => 'decimal:2',
        'total_income' => 'decimal:2',
        'total_expense' => 'decimal:2',
        'balance_amount' => 'decimal:2',
        'work_order_amount' => 'decimal:2',
        'pre_invoice_amount' => 'decimal:2',
        'work_completed_percentage' => 'decimal:2'
    ];

    // Relationships
    public function invoices()
    {
        return $this->hasMany(ProjectInvoice::class);
    }

    public function expenses()
    {
        return $this->hasMany(ProjectExpense::class);
    }

    public function payments()
    {
        return $this->hasMany(ProjectPayment::class);
    }

    // Accessors for calculated fields
    public function getTotalInvoiceAmountAttribute()
    {
        return $this->invoices()->sum('invoice_amount');
    }

    public function getTotalReceivedAmountAttribute()
    {
        return $this->invoices()->sum('received_amount');
    }

    public function getTotalExpenseAmountAttribute()
    {
        return $this->expenses()->sum('expense_amount');
    }

    public function getNetProfitAttribute()
    {
        return $this->total_invoice_amount - $this->total_expense_amount;
    }

    public function getPendingInvoiceAmountAttribute()
    {
        return $this->invoices()->sum('pending_amount');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    // Helper method to update project totals
    public function updateProjectTotals()
    {
        $totalIncome = $this->invoices()->sum('received_amount');
        $totalExpense = $this->expenses()->sum('expense_amount');
        $balanceAmount = $totalIncome - $totalExpense;

        $this->update([
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'balance_amount' => $balanceAmount
        ]);
    }
}
