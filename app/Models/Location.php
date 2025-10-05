<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $fillable = ['name', 'type', 'capacity', 'current_occupancy', 'area', 'status'];

    public function livestock() { return $this->hasMany(Livestock::class); }
}
