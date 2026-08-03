<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Settings extends Model
{
    protected $fillable = [
        'user_id', 'farm_name', 'currency', 'timezone',
        'notifications', 'preferences'
    ];
    protected $casts = [
        'notifications' => 'array',
        'preferences' => 'array'
    ];

    public function user() { return $this->belongsTo(User::class); }
}
