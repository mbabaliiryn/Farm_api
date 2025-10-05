<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HealthSchedule extends Model
{
    protected $fillable = [
        'type', 'scheduled_date', 'animal_ids', 'medication',
        'status', 'notes', 'completed_date', 'administered_by'
    ];
    protected $casts = [
        'scheduled_date' => 'date',
        'completed_date' => 'date',
        'animal_ids' => 'array'
    ];

    public function administrator() { return $this->belongsTo(User::class, 'administered_by'); }
}
