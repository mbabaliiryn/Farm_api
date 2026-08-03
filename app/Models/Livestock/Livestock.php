<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class Livestock extends Model
{
    protected $table = 'livestocks';

    protected $fillable = [
        'user_id',
        'business_id',
        'branch_id',
        'animal_code',
        'tag_id',
        'qr_code',
        'species',
        'breed',
        'gender',
        'birth_date',
        'status',
        'source',
        'purchase_date',
        'purchase_price',
        'location_id',
        'batch_id',
        'mother_id',
        'father_id',
        'photo_path',
        'notes',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'purchase_date' => 'date',
    ];

    // Relationships
    public function mother()
    {
        return $this->belongsTo(Livestock::class, 'mother_id');
    }

    public function father()
    {
        return $this->belongsTo(Livestock::class, 'father_id');
    }

    public function weights()
    {
        return $this->hasMany(AnimalWeight::class);
    }

    public function reproductionRecords()
    {
        return $this->hasMany(AnimalReproductionRecord::class, 'animal_id');
    }

    public function healthRecords()
    {
        return $this->hasMany(AnimalHealthRecord::class, 'animal_id');
    }

    public function treatments()
    {
        return $this->hasMany(Treatment::class, 'animal_id');
    }

    public function healthSchedules()
    {
        return $this->hasMany(HealthSchedule::class, 'animal_id');
    }

    public function movements()
    {
        return $this->hasMany(AnimalMovement::class, 'animal_id');
    }

    public function sales()
    {
        return $this->hasMany(AnimalSale::class, 'animal_id');
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function feedAllocations()
    {
        return $this->hasMany(FeedAllocation::class, 'animal_id');
    }

    public function productions()
    {
        return $this->hasMany(Production::class, 'animal_id');
    }
}
