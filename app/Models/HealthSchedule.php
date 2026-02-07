<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HealthSchedule extends Model
{
    protected $fillable = [
        'business_id', 'branch_id', 'type', 'scheduled_date', 'animal_id', 'medication',
        'status', 'notes', 'completed_date', 'administered_by', 'species','condition', 'tag_id','date','treatment'
    ];
    protected $casts = [
        'scheduled_date' => 'date',
        'completed_date' => 'date',
        'animal_ids' => 'array'
    ];

    public function administrator() { return $this->belongsTo(User::class, 'administered_by'); }
}
