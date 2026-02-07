<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'title',
        'description',
        'assigned_to',
        'priority',
        'status',
        'due_date',
        'category',
        'related_entity_type',
        'related_entity_id',
        'completed_at',
        'task_type',
        'start_date',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'datetime',
        'related_entity_id' => 'integer',
    ];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }

    public function assignee()
    {
        return $this->belongsTo(\App\Models\Staff::class, 'assigned_to')
            ->select('id', 'first_name', 'last_name');
    }
}
