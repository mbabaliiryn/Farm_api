<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Feed extends Model
{
    protected $table = 'feeds';
    protected $fillable = [
        'name', 'type', 'quantity', 'unit', 'cost_per_unit',
        'supplier', 'reorder_level', 'last_restocked'
    ];
    protected $casts = ['last_restocked' => 'date'];
}
