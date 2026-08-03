<?php

namespace App\Models\Poultry;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;
use App\Models\Core\Inventory;

class FlockFeedConsumption extends Model
{
    use HasFactory;

    protected $fillable = [
        'flock_id', 'date', 'inventory_id', 
        'feed_type', 'quantity', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
        'quantity' => 'decimal:2',
    ];

    public function flock()
    {
        return $this->belongsTo(Flock::class);
    }

    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}