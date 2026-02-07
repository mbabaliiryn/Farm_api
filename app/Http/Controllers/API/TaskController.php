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
        $query = Task::with(['assignee:id,first_name,last_name', 'livestock:id,tag_id,species'])
            ->where('business_id', $user->business_id);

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
            ->orderByRaw("FIELD(priority, 'urgent', 'critical', 'high', 'medium', 'low')")
            ->get();

        return response()->json($tasks);
    }

    public function store(Request $request)
    {
        // Normalize case and format
        if ($request->has('priority')) {
            $request->merge(['priority' => strtolower($request->priority)]);
        }
        if ($request->has('status')) {
            $val = strtolower($request->status);
            $val = str_replace(' ', '-', $val); // Convert 'In Progress' to 'in-progress'
            $request->merge(['status' => $val]);
        }

        $request->validate([
            'title'        => 'required|string|max:255',
            'priority'     => 'required|in:low,medium,high,critical,urgent',
            'status'       => 'required|in:pending,in-progress,completed,on-hold,cancelled',
            'task_type'    => 'nullable|in:Feeding,Medical,Maintenance,Cleaning,Harvesting,Other',
            'assigned_to'  => 'nullable|exists:staff,id',
            'livestock_id' => 'nullable|exists:livestock,id',
            'due_date'     => 'nullable|date',
            'start_date'   => 'nullable|date',
        ]);

        $user = auth()->user();
        $data = $request->all();
        $data['business_id'] = $user->business_id;
        $data['branch_id'] = $user->branch_id;

        $task = Task::create($data);

        return response()->json($task->load(['assignee', 'livestock']), 201);
    }

    public function update(Request $request, $id)
    {
        // Normalize case and format
        if ($request->has('priority')) {
            $request->merge(['priority' => strtolower($request->priority)]);
        }
        if ($request->has('status')) {
            $val = strtolower($request->status);
            $val = str_replace(' ', '-', $val); 
            $request->merge(['status' => $val]);
        }

        $request->validate([
            'title'        => 'sometimes|required|string|max:255',
            'priority'     => 'sometimes|required|in:low,medium,high,critical,urgent',
            'status'       => 'sometimes|required|in:pending,in-progress,completed,on-hold,cancelled',
            'task_type'    => 'sometimes|nullable|in:Feeding,Medical,Maintenance,Cleaning,Harvesting,Other',
            'assigned_to'  => 'nullable|exists:staff,id',
            'livestock_id' => 'nullable|exists:livestock,id',
            'due_date'     => 'sometimes|nullable|date',
            'start_date'   => 'sometimes|nullable|date',
        ]);

        $task = Task::findOrFail($id);
        $task->update($request->all());

        // Auto-set completion timestamp
        if ($request->input('status') === 'completed' && !$task->completed_at) {
            $task->update(['completed_at' => now()]);
        }

        return response()->json($task->load(['assignee', 'livestock']));
    }

    public function destroy($id)
    {
        Task::findOrFail($id)->delete();
        return response()->json(['message' => 'Task deleted successfully']);
    }
}
