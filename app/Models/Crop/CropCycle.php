<?php

namespace App\Models\Crop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CropCycle extends Model
{
    use HasFactory;

    protected $fillable = [
        'field_id', 'crop_variety', 'planting_date', 
        'expected_harvest_date', 'actual_harvest_date', 
        'seed_quantity', 'status'
    ];

    protected $casts = [
        'planting_date' => 'date',
        'expected_harvest_date' => 'date',
        'actual_harvest_date' => 'date',
        'seed_quantity' => 'decimal:2',
    ];

    public function field()
    {
        return $this->belongsTo(Field::class);
    }

    public function fieldInputs()
    {
        return $this->hasMany(FieldInput::class);
    }

    public function harvests()
    {
        return $this->hasMany(Harvest::class);
    }

    public function scoutings()
    {
        return $this->hasMany(CropScouting::class);
    }
}