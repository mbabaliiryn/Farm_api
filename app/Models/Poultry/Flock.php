<?php

namespace App\Models\Poultry;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\Business;
use App\Models\Core\Branch;

class Flock extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'branch_id', 'batch_id', 'breed', 
        'bird_type', 'hatch_date', 'house_assignment', 
        'initial_quantity', 'current_quantity', 'status'
    ];

    protected $casts = [
        'hatch_date' => 'date',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function eggCollections()
    {
        return $this->hasMany(EggCollection::class);
    }

    public function mortalities()
    {
        return $this->hasMany(FlockMortality::class);
    }

    public function healthRecords()
    {
        return $this->hasMany(PoultryHealthRecord::class);
    }

    public function feedConsumptions()
    {
        return $this->hasMany(FlockFeedConsumption::class);
    }
}