<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnimalHealthRecord extends Model
{
    protected $table = 'animal_health_records';

    protected $fillable = [
        'animal_id',
        'type',              // vaccine | treatment | deworming
        'treatment_name',
        'administered_date',
        'next_due_date',
        'cost',
        'vet_name',
        'notes',
    ];

    protected $casts = [
        'administered_date' => 'date',
        'next_due_date' => 'date',
    ];

    public function animal() {
        return $this->belongsTo(Livestock::class, 'animal_id');
    }
}