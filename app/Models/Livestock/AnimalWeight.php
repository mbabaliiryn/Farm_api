<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class AnimalWeight extends Model
{
    protected $table = 'animal_weights';

    protected $fillable = [
        'animal_id',
        'weight',
        'recorded_at',
        'recorded_by',
        'notes',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    public function animal() {
        return $this->belongsTo(Livestock::class, 'animal_id');
    }
}