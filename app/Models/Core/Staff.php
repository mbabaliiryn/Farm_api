<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    protected $fillable = [
        'employee_id',
        'first_name',
        'last_name',
        'role',
        'join_date',
        'contact',
        'status',
        'position_id',
        'business_id',
        'branch_id',
    ];

    // Relationships
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function position()
    {
        return $this->belongsTo(StaffPosition::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    // Optional related models for payroll context
    public function salaries()
    {
        return $this->hasMany(StaffSalary::class);
    }

    public function advances()
    {
        return $this->hasMany(StaffAdvance::class);
    }

    public function allowancePayments()
    {
        return $this->hasMany(AllowancePayment::class);
    }

    public function salaryAdvancePayments()
    {
        return $this->hasMany(SalaryAdvancePayment::class);
    }

    public function salaryPayments()
    {
        return $this->hasMany(SalaryPayment::class);
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'employee_id', 'id');
    }
}
