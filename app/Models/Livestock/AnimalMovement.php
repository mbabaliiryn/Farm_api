<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class AnimalMovement extends Model
{
    protected $table = 'animal_movements';

    protected $fillable = [
        'animal_id',
        'from_location_id',
        'to_location_id',
        'movement_date',
        'reason',
    ];

    protected $casts = [
        'movement_date' => 'date',
    ];

    public function animal() {
        return $this->belongsTo(Livestock::class, 'animal_id');
    }

    public function fromLocation() {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation() {
        return $this->belongsTo(Location::class, 'to_location_id');
    }
}