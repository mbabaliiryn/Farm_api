<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class AllowancePayment extends Model
{
    protected $fillable = [
        'staff_id',
        'amount_disbursed',
        'month_year',
        'disbursed_on',
        'payment_method',
        'business_id',
        'branch_id',
        'user_id'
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
