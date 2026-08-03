<?php

namespace App\Models\Crop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\Inventory;
use App\Models\Core\User;

class FieldInput extends Model
{
    use HasFactory;

    protected $fillable = [
        'crop_cycle_id', 'date', 'input_type', 'inventory_id', 
        'input_name', 'quantity', 'method', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
        'quantity' => 'decimal:2',
    ];

    public function cropCycle()
    {
        return $this->belongsTo(CropCycle::class);
    }

    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}