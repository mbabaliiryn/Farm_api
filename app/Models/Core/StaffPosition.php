<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class StaffPosition extends Model
{
    protected $fillable = ['title', 'department', 'description', 'base_salary', 'status', 'branch_id', 'business_id', 'user_id'];

    public function staff()
    {
        return $this->hasMany(Staff::class);
    }
}