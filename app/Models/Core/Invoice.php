<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'business_id', 'branch_id', 'invoice_number', 'date', 'customer_name', 'customer_contact',
        'items', 'subtotal', 'tax', 'total', 'status',
        'payment_date', 'due_date'
    ];
    protected $casts = [
        'date' => 'date',
        'payment_date' => 'date',
        'due_date' => 'date',
        'items' => 'array'
    ];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
}
