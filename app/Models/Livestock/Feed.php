<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class Feed extends Model
{
    protected $table = 'feeds';
    protected $fillable = [
        'business_id', 'branch_id', 'name', 'type', 'quantity', 'unit', 'cost_per_unit',
        'supplier', 'supplier_id', 'batch_number', 'expiry_date', 'description', 'reorder_level', 'last_restocked'
    ];
    protected $casts = ['last_restocked' => 'date'];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function supplierRel() { return $this->belongsTo(Supplier::class, 'supplier_id'); }
}
