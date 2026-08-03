<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class AssetDepreciation extends Model
{
    protected $fillable = [
        'asset_id', 'period_start', 'period_end', 'depreciation_amount',
        'accumulated_depreciation', 'book_value', 'notes'
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'depreciation_amount' => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'book_value' => 'decimal:2',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }
}
