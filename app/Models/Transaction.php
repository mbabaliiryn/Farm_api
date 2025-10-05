<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'date', 'type', 'category', 'amount', 'description',
        'payment_method', 'reference', 'related_entity_type', 'related_entity_id'
    ];
    protected $casts = ['date' => 'date'];
}
