<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
    public function users(){
        return $this->hasMany(User::class, 'business_id', 'id');
    }
    //Business → hasMany Branches
    public function branches()
    {
        return $this->hasMany(Branch::class, 'business_id', 'id');
    }
    // public function country()
    // {
    //     return $this->belongsTo(Country::class, 'country_id', 'id');
    // }
    // public function license()
    // {
    //     return $this->belongsTo(Licence::class, 'business_id', 'id');
    // }
    // public function currency()
    // {
    //     return $this->belongsTo(Country::class, 'currency_code', 'id');
    // }
}
