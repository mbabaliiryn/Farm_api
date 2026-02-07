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
        'task_type',
        'livestock_id',
        'field_id',
        'equipment_id',
        'notes',
        'start_date',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'start_date' => 'date',
        'completed_at' => 'datetime',
        'related_entity_id' => 'integer',
        'livestock_id' => 'integer',
        'field_id' => 'integer',
        'equipment_id' => 'integer',
    ];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }

    public function livestock()
    {
        return $this->belongsTo(Livestock::class, 'livestock_id');
    }

    public function assignee()
    {
        return $this->belongsTo(\App\Models\Staff::class, 'assigned_to')
            ->select('id', 'first_name', 'last_name');
    }
}
