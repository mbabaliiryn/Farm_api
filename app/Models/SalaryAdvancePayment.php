<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryAdvancePayment extends Model
{
    protected $fillable = [
        'staff_id',
        'amount_disbursed',
        'month_year',
        'disbursed_on',
        'payment_method'
    ];

    protected $casts = [
        'amount_disbursed' => 'decimal:2',
        'disbursed_on' => 'date'
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
