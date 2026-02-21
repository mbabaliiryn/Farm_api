<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeedAllocation extends Model
{
    protected $fillable = [
        'user_id', 'branch_id', 'business_id',
        'animal_id', 'feed_id', 'quantity', 'date', 'notes'
    ];

    public function feed()
    {
        return $this->belongsTo(FeedInventory::class, 'feed_id');
    }

    public function animal()
    {
        return $this->belongsTo(Livestock::class, 'animal_id');
    }
}