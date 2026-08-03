<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = [
        'user_id', 'branch_id', 'business_id',
        'first_name', 'last_name', 'role',
        'department', 'salary', 'allowances',
        'bank_account', 'tax_id', 'status'
    ];

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class);
    }
}