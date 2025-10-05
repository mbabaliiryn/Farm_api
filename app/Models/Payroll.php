<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $table = 'payroll';
    protected $fillable = [
        'employee_id', 'period_start', 'period_end', 'base_salary',
        'bonuses', 'deductions', 'net_pay', 'payment_date',
        'payment_method', 'status'
    ];
    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'payment_date' => 'date'
    ];

    public function employee() { return $this->belongsTo(Employee::class); }
}

