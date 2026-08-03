<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = [
        'employee_id', 'date', 'check_in', 'check_out', 'hours_worked'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}