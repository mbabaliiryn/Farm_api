<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    // The application currently stores staff payrolls in the `staff_payrolls` table.
    protected $table = 'staff_payrolls';

    protected $fillable = [
        'staff_id', 'gross_pay', 'payee', 'nssf', 'branch_id', 'business_id', 'user_id', 'status'
    ];

    protected $casts = [
        'gross_pay' => 'decimal:2',
        'payee' => 'decimal:2',
        'nssf' => 'decimal:2',
        'status' => 'boolean'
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

