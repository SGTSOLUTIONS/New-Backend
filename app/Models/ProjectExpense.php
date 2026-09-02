<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectExpense extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'expense_title', 'description', 'amount', 'expense_date',
        'category', 'sub_category',
        'vendor_name', 'vendor_contact',
        'bill_no', 'bill_date', 'bill_file',
        'payment_status', 'payment_date', 'payment_reference', 'payment_mode',
        'remarks'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
        'bill_date' => 'date',
        'payment_date' => 'date',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    // Boot method to update project totals
    protected static function booted()
    {
        static::saved(function ($expense) {
            if ($expense->project) {
                $expense->project->updateFinancials();
            }
        });

        static::deleted(function ($expense) {
            if ($expense->project) {
                $expense->project->updateFinancials();
            }
        });
    }
}
