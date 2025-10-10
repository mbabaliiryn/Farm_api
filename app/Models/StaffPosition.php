<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffPosition extends Model
{
    protected $fillable = ['title', 'department', 'description', 'base_salary', 'status'];

    public function staff()
    {
        return $this->hasMany(Staff::class);
    }
}