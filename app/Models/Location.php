<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $fillable = ['business_id', 'branch_id', 'name', 'type', 'capacity', 'current_occupancy', 'area', 'status'];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function livestock() { return $this->hasMany(Livestock::class); }
}
