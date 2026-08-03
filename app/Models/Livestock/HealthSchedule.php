<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class HealthSchedule extends Model
{
    protected $fillable = [
        'business_id', 'branch_id', 'type', 'scheduled_date', 'animal_id', 'medication',
        'medication_id', 'status', 'notes', 'completed_date', 'administered_by', 
        'species','condition', 'tag_id','date','treatment'
    ];
    
    protected $casts = [
        'scheduled_date' => 'date',
        'completed_date' => 'date',
        'date' => 'date',
        'animal_ids' => 'array'
    ];

    public function administrator() { 
        return $this->belongsTo(User::class, 'administered_by'); 
    }

    public function animal() {
        return $this->belongsTo(Livestock::class, 'animal_id');
    }

    public function medicationRel() {
        return $this->belongsTo(Medication::class, 'medication_id');
    }

    public function business() {
        return $this->belongsTo(Business::class);
    }

    public function branch() {
        return $this->belongsTo(Branch::class);
    }

}
