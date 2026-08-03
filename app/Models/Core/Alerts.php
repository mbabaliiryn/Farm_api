<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    protected $fillable = [
        'user_id', 'branch_id', 'business_id',
        'type', 'target_id', 'message', 'status', 'triggered_at'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}