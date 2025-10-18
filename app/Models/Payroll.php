<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $table = 'payrolls';
    protected $fillable = [
        'employee_id', 'staff_id', 'period_start', 'period_end', 'base_salary',
        'gross_pay', 'payee', 'nssf', 'bonuses', 'deductions', 'net_pay',
        'payment_date', 'payment_method', 'status', 'user_id'
    ];
    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'payment_date' => 'date',
        'gross_pay' => 'decimal:2',
        'payee' => 'decimal:2',
        'nssf' => 'decimal:2',
        'base_salary' => 'decimal:2',
        'bonuses' => 'decimal:2',
        'deductions' => 'decimal:2',
        'net_pay' => 'decimal:2'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

