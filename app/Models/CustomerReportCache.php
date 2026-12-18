<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerReportCache extends Model
{
    protected $table = 'customer_report_cache';
    
    protected $fillable = [
        'customer_id',
        'report_date',
        'revenue',
        'sales',
        'total_orders',
        'total_quoted_products',
        'has_payment',
        'has_quote'
    ];
    
    protected $casts = [
        'revenue' => 'decimal:2',
        'sales' => 'decimal:2',
        'report_date' => 'date',
        'has_payment' => 'boolean',
        'has_quote' => 'boolean',
    ];
    
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}

