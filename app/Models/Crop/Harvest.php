<?php

namespace App\Models\Crop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;

class Harvest extends Model
{
    use HasFactory;

    protected $fillable = [
        'crop_cycle_id', 'date', 'yield_quantity', 'yield_unit', 
        'quality_grade', 'notes', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
        'yield_quantity' => 'decimal:2',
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