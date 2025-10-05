<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = [
        'title', 'description', 'assigned_to', 'priority', 'status',
        'due_date', 'category', 'related_entity_type',
        'related_entity_id', 'completed_at'
    ];
    protected $casts = ['due_date' => 'date', 'completed_at' => 'datetime'];

    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
}
