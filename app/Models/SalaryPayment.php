<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryPayment extends Model
{
    protected $fillable = [
        'staff_id',
        'payment_type',
        'month_year',
        'disbursed_on',
        'payment_method',
        'amount',
        'batch_id'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'disbursed_on' => 'date'
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
