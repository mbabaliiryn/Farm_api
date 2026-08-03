<?php

namespace App\Models\Crop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;

class CropScouting extends Model
{
    use HasFactory;

    protected $fillable = [
        'crop_cycle_id', 'date', 'growth_stage', 'pest_sightings', 
        'disease_sightings', 'notes', 'photo_path', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function cropCycle()
    {
        return $this->belongsTo(CropCycle::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}