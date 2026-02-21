<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $fillable = [
        'user_id', 'branch_id', 'business_id',
        'item_name', 'category', 'quantity', 'unit',
        'min_stock_alert', 'supplier_id', 'expiry_date'
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}