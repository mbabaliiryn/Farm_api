<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class AnimalReproductionRecord extends Model
{
    protected $table = 'animal_reproduction_records';

    protected $fillable = [
        'user_id',
        'business_id',
        'branch_id',
        'animal_id',
        'breeding_date',
        'pregnancy_check_date',
        'pregnancy_status', // pregnant | not_pregnant
        'expected_delivery_date',
        'delivery_date',
        'offspring_count',
        'notes',
    ];

    protected $casts = [
        'breeding_date' => 'date',
        'pregnancy_check_date' => 'date',
        'expected_delivery_date' => 'date',
        'delivery_date' => 'date',
    ];

    public function animal() {
        return $this->belongsTo(Livestock::class, 'animal_id');
    }
}