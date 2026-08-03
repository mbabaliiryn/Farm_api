<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    protected $table = 'batches';

    protected $fillable = [
        'business_id',
        'branch_id',
        'name',
        'description',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function animals() {
        return $this->hasMany(Livestock::class, 'batch_id');
    }

    public function business() {
        return $this->belongsTo(Business::class);
    }

    public function branch() {
        return $this->belongsTo(Branch::class);
    }

}
