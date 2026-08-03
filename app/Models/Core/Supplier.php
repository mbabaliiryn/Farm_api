<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'user_id', 'branch_id', 'business_id',
        'name', 'contact', 'email', 'address', 'rating'
    ];

    public function feedInventory()
    {
        return $this->hasMany(FeedInventory::class);
    }

    public function inventoryItems()
    {
        return $this->hasMany(Inventory::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

}
