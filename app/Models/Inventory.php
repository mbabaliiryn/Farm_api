<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $table = 'inventories';
    protected $fillable = [
        'business_id', 'branch_id', 'name', 'category', 'quantity', 'unit', 'cost_per_unit',
        'supplier', 'reorder_level', 'expiry_date', 'last_restocked'
    ];
    protected $casts = ['expiry_date' => 'date', 'last_restocked' => 'date'];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
}
