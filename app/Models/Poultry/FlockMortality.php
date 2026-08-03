<?php

namespace App\Models\Poultry;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;

class FlockMortality extends Model
{
    use HasFactory;

    protected $fillable = [
        'flock_id', 'date', 'quantity', 'cause', 
        'notes', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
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