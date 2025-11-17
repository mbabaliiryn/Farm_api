<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Treatment extends Model
{
    protected $fillable = [
        'animal_id', 'date', 'diagnosis', 'treatment', 'medication',
        'dosage', 'cost', 'veterinarian', 'follow_up_date',
        'administered_by', 'notes','status','condition'
    ];
    protected $casts = ['date' => 'date', 'follow_up_date' => 'date'];

    public function animal() { return $this->belongsTo(Livestock::class, 'animal_id'); }
    public function administrator() { return $this->belongsTo(User::class, 'administered_by'); }
}
