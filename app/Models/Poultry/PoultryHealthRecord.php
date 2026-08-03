<?php

namespace App\Models\Poultry;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;

class PoultryHealthRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'flock_id', 'date', 'vaccine_or_medication', 
        'method', 'dosage', 'administered_by'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function flock()
    {
        return $this->belongsTo(Flock::class);
    }

    public function administrator()
    {
        return $this->belongsTo(User::class, 'administered_by');
    }
}