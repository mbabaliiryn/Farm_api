<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $fillable = [
        'user_id', 'branch_id', 'business_id',
        'name', 'type', 'area_size', 'gps_coordinates'
    ];
}