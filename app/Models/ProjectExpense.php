<?php
// app/Models/ProjectExpense.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectExpense extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'expense_category',
        'expense_date',
        'expense_amount',
        'expense_type',
        'vendor_name',
        'bill_no',
        'bill_date',
        'bill_file',
        'payment_status',
        'payment_date',
        'payment_mode',
        'payment_reference',
        'description',
        'remarks',
        'is_active'
    ];

    protected $casts = [
        'expense_date' => 'date',
        'bill_date' => 'date',
        'payment_date' => 'date',
        'expense_amount' => 'decimal:2',
        'is_active' => 'boolean'
    ];

    // Relationships
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    // Accessor to get full URL of bill file
    public function getBillFileUrlAttribute()
    {
        if ($this->bill_file) {
            return asset('storage/' . $this->bill_file);
        }
        return null;
    }

    // Boot method
    protected static function booted()
    {
        static::saved(function ($expense) {
            if ($expense->project) {
                $expense->project->updateProjectTotals();
            }
        });

        static::deleted(function ($expense) {
            if ($expense->project) {
                $expense->project->updateProjectTotals();
            }
        });
    }

    // Scopes
    public function scopeByCategory($query, $category)
    {
        return $query->where('expense_category', $category);
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'unpaid');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDateRange($query, $from, $to)
    {
        return $query->whereBetween('expense_date', [$from, $to]);
    }

    // Helper method to mark as paid
    public function markAsPaid($paymentData = [])
    {
        $this->payment_status = 'paid';
        $this->payment_date = $paymentData['payment_date'] ?? now();
        $this->payment_mode = $paymentData['payment_mode'] ?? 'cash';
        $this->payment_reference = $paymentData['payment_reference'] ?? null;
        $this->save();

        return $this;
    }
}
