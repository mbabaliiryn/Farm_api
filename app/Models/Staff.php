<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    protected $fillable = ['employee_id', 'position_id', 'join_date', 'status','contact','role'];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function position()
    {
        return $this->belongsTo(StaffPosition::class);
    }

    public function salaries()
    {
        return $this->hasMany(StaffSalary::class);
    }

    public function advances()
    {
        return $this->hasMany(StaffAdvance::class);
    }
}