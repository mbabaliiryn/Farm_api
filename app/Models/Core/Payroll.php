<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $fillable = [
        'staff_id', 'period_start', 'period_end',
        'gross_pay', 'payee', 'nssf', 'net_salary', 'generated_by','user_id',
        'branch_id', 'business_id'
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}