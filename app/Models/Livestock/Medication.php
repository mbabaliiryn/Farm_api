<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Medication extends Model
{
    protected $fillable = [
        'business_id', 'branch_id', 'name', 'type', 'dosage',
        'withdrawal_period_days', 'manufacturer', 'batch_number',
        'expiry_date', 'quantity', 'unit', 'cost_per_unit',
        'storage_requirements', 'notes'
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'withdrawal_period_days' => 'integer',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function healthRecords()
    {
        return $this->hasMany(AnimalHealthRecord::class, 'medication_id');
    }

    public function treatments()
    {
        return $this->hasMany(Treatment::class, 'medication_id');
    }

}

