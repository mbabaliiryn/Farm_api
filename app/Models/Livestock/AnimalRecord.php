<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class AnimalRecord extends Model
{
    protected $fillable = ['animal_id', 'type', 'date', 'details', 'notes', 'recorded_by'];
    protected $casts = ['date' => 'date', 'details' => 'array'];

    public function animal() { return $this->belongsTo(Livestock::class, 'animal_id'); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
}
