<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = [
        'first_name', 'last_name', 'email', 'phone', 'position',
        'department', 'hire_date', 'salary', 'payment_frequency', 'status'
    ];
    protected $casts = ['hire_date' => 'date'];

    public function payrolls() { return $this->hasMany(Payroll::class); }
}
