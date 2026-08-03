<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use App\Models\Depreciation;

class Asset extends Model
{
    protected $fillable = [
        'business_id', 'branch_id', 'name', 'category', 'purchase_date',
        'purchase_price', 'salvage_value', 'useful_life_years', 
        'depreciation_method', 'current_value', 'status', 'notes'
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'purchase_price' => 'decimal:2',
        'salvage_value' => 'decimal:2',
        'current_value' => 'decimal:2',
    ];

    // Depreciation methods: straight_line, declining_balance

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

        public function depreciations()
        {
            return $this->hasMany(Depreciation::class);
        }
    }
