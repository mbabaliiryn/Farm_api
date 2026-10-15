<?php

namespace App\Models\Core;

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

    // Module tracking
    public function enterprises()
    {
        return $this->hasMany(BusinessEnterprise::class, 'business_id', 'id');
    }

    public function getActiveEnterprisesAttribute()
    {
        $enterprises = $this->relationLoaded('enterprises')
            ? $this->getRelation('enterprises')
            : $this->enterprises()->where('is_active', true)->get();

        return $enterprises
            ->where('is_active', true)
            ->pluck('enterprise_type')
            ->values()
            ->toArray();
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
