<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = ['first_name','last_name', 'email', 'password', 'role','status', 'business_id', 'branch_id'];
    protected $hidden = ['password', 'remember_token'];

    public function isAdmin() { return $this->role === 'admin'; }
    public function isManager() { return in_array($this->role, ['admin', 'manager']); }

    public function staff()
    {
        return $this->hasOne(Staff::class, 'employee_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id', 'id');
    }
}
