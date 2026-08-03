<?php

namespace App\Models\Poultry;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;

class EggCollection extends Model
{
    use HasFactory;

    protected $fillable = [
        'flock_id', 'date', 'good_eggs', 'damaged_eggs', 
        'total_weight', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
        'total_weight' => 'decimal:2',
    ];

    public function flock()
    {
        return $this->belongsTo(Flock::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}