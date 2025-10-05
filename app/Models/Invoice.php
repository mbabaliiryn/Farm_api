<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number', 'date', 'customer_name', 'customer_contact',
        'items', 'subtotal', 'tax', 'total', 'status',
        'payment_date', 'due_date'
    ];
    protected $casts = [
        'date' => 'date',
        'payment_date' => 'date',
        'due_date' => 'date',
        'items' => 'array'
    ];
}
