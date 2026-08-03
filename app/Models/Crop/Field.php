<?php

namespace App\Models\Crop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\Business;
use App\Models\Core\Branch;

class Field extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'branch_id', 'name', 'area_size', 
        'area_unit', 'soil_type', 'gps_coordinates', 'status'
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function cropCycles()
    {
        return $this->hasMany(CropCycle::class);
    }
}