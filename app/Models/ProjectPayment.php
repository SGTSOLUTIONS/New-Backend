<?php
// app/Models/ProjectPayment.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'project_invoice_id',
        'amount',
        'payment_date',
        'payment_type',
        'payment_mode',
        'reference_no',
        'bank_name',
        'cheque_no',
        'description',
        'remarks'
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2'
    ];

    // Relationships
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function invoice()
    {
        return $this->belongsTo(ProjectInvoice::class, 'project_invoice_id');
    }

    // Scopes
    public function scopeIncome($query)
    {
        return $query->where('payment_type', 'income');
    }

    public function scopeExpense($query)
    {
        return $query->where('payment_type', 'expense');
    }

    public function scopeDateRange($query, $from, $to)
    {
        return $query->whereBetween('payment_date', [$from, $to]);
    }
}
