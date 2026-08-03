<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $guarded = [];
    use HasFactory;
    public function user(){
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
    public function business(){
        return $this->belongsTo(Business::class, 'business_id', 'id');
    }
    public function users(){
        return $this->hasMany(User::class, 'branch_id', 'id');
    }
    public function livestock(){
        return $this->hasMany(Livestock::class, 'branch_id', 'id');
    }
    public function employees(){
        return $this->hasMany(Employee::class, 'branch_id', 'id');
    }
    public function inventory(){
        return $this->hasMany(Inventory::class, 'branch_id', 'id');
    }

    // public function country()
    // {
    //     return $this->belongsTo(Country::class, 'country_id', 'id');
    // }
    // public function currency()
    // {
    //     return $this->belongsTo(Country::class, 'currency_code', 'id');
    // }
}
