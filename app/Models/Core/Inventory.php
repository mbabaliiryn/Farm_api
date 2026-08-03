<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $table = 'inventory';

    protected $fillable = [
        'user_id', 'branch_id', 'business_id', 'enterprise_type',
        'item_name', 'category', 'quantity', 'unit',
        'min_stock_alert', 'supplier_id', 'expiry_date',
        'valuation_method' // FIFO or LIFO
    ];

    protected $casts = [
        'expiry_date' => 'date',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
