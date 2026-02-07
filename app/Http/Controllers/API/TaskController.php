<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Task::with('assignee:id,first_name,last_name')->where('business_id', $user->business_id);

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->has('status')) {
            $query->where('status', strtolower($request->status));
        }

        if ($request->has('priority')) {
            $query->where('priority', strtolower($request->priority));
        }

        if ($request->has('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        $tasks = $query
            ->orderBy('due_date')
            ->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')")
            ->get();

        return response()->json($tasks);
    }

    public function store(Request $request)
    {
        // Normalize case
        if ($request->has('priority')) {
            $request->merge(['priority' => strtolower($request->priority)]);
        }
        if ($request->has('status')) {
            $request->merge(['status' => strtolower($request->status)]);
        }

        $request->validate([
            'title'       => 'required|string|max:255',
            'priority'    => 'required|in:low,medium,high,urgent',
            'status'      => 'required|in:pending,in-progress,completed,cancelled',
            'assigned_to' => 'nullable|exists:staff,id',
        ]);

        $user = auth()->user();
        $data = $request->only([
            'title', 'description', 'assigned_to', 'priority', 'status',
            'due_date', 'category', 'related_entity_type', 'related_entity_id', 'task_type','start_date', 'completed_at'
        ]);
        $data['business_id'] = $user->business_id;
        $data['branch_id'] = $user->branch_id;

        $task = Task::create($data);

        return response()->json($task, 201);
    }

    public function update(Request $request, $id)
    {
        if ($request->has('priority')) {
            $request->merge(['priority' => strtolower($request->priority)]);
        }
        if ($request->has('status')) {
            $request->merge(['status' => strtolower($request->status)]);
        }

        $request->validate([
            'title'       => 'sometimes|required|string|max:255',
            'priority'    => 'sometimes|required|in:low,medium,high,urgent',
            'status'      => 'sometimes|required|in:pending,in-progress,completed,cancelled',
            'assigned_to' => 'nullable|exists:staff,id',
        ]);

        $task = Task::findOrFail($id);

        $task->update($request->only([
            'title','description','assigned_to','priority','status',
            'due_date','category','related_entity_type','related_entity_id', 'task_type','start_date', 'completed_at'
        ]));

        // Auto-set completion timestamp
        if ($request->input('status') === 'completed' && !$task->completed_at) {
            $task->update(['completed_at' => now()]);
        }

        return response()->json($task);
    }

    public function destroy($id)
    {
        Task::findOrFail($id)->delete();
        return response()->json(['message' => 'Task deleted successfully']);
    }
}
