<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    protected $table = 'batches';

    protected $fillable = [
        'business_id',
        'name',
        'description',
    ];

    public function animals() {
        return $this->hasMany(Livestock::class, 'batch_id');
    }
}