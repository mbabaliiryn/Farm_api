<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = [
        'user_id', 'branch_id', 'business_id', 'enterprise_type',
        'title', 'description', 'assigned_to',
        'location_id', 'priority', 'status',
        'due_date', 'recurrence_rule'
    ];

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }
}