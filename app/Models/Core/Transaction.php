<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'business_id', 'branch_id', 'date', 'type', 'category', 'amount', 'description',
        'payment_method', 'reference', 'related_entity_type', 'related_entity_id'
    ];
    protected $casts = ['date' => 'date'];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
}
