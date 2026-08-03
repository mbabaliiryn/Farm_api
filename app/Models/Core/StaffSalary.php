<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class StaffSalary extends Model
{
    protected $fillable = [
        'staff_id', 'basic_salary', 'allowances', 'deductions', 
        'net_salary', 'month', 'status'
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}