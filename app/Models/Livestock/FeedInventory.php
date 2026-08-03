<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class FeedInventory extends Model
{
    protected $table = 'feed_inventory';

    protected $fillable = [
        'user_id', 'branch_id', 'business_id',
        'feed_type', 'nutritional_info', 'quantity',
        'unit', 'cost_per_unit', 'supplier_id', 'min_stock_alert'
    ];

    protected $casts = [
        'nutritional_info' => 'array',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function allocations()
    {
        return $this->hasMany(FeedAllocation::class, 'feed_id');
    }
}
