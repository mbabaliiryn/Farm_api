<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class FeedConsumption extends Model
{
    protected $table = 'feed_consumption';
    protected $fillable = ['date', 'feed_id', 'quantity', 'animal_group', 'animal_ids', 'recorded_by'];
    protected $casts = ['date' => 'date', 'animal_ids' => 'array'];

    public function feed() { return $this->belongsTo(Feed::class); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
}
