<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffAdvance extends Model
{
    protected $fillable = [
        'staff_id', 'amount', 'advance_date', 'reason',
        'repayment_months', 'monthly_deduction', 'status'
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}