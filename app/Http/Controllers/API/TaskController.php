<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * List tasks
     *
     * Returns a list of tasks with optional filters for status, priority, and assigned user.
     *
     * @group Task Management
     * @queryParam status string Filter by task status (pending, in-progress, completed, cancelled). Example: pending
     * @queryParam priority string Filter by task priority (low, medium, high, urgent). Example: high
     * @queryParam assigned_to integer Filter by assigned user ID. Example: 3
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "title": "Check livestock health",
     *     "priority": "high",
     *     "status": "pending",
     *     "due_date": "2025-10-10",
     *     "assigned_to": 3,
     *     "assignee": {"id": 3, "name": "John Doe"}
     *   }
     * ]
     */
    public function index(Request $request)
    {
        $query = Task::with('assignee:id,name');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->has('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        $tasks = $query->orderBy('due_date')->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')")->get();
        return response()->json($tasks);
    }

    /**
     * Store a new task
     *
     * Creates a new task with title, priority, and status.
     *
     * @group Task Management
     * @bodyParam title string required Task title. Example: Feed the livestock
     * @bodyParam priority string Task priority (low, medium, high, urgent). Example: urgent
     * @bodyParam status string Task status (pending, in-progress, completed, cancelled). Example: pending
     * @bodyParam assigned_to integer Optional ID of the assigned user. Example: 3
     *
     * @response 201 {
     *   "id": 1,
     *   "title": "Feed the livestock",
     *   "priority": "urgent",
     *   "status": "pending",
     *   "assigned_to": 3
     * }
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'priority' => 'in:low,medium,high,urgent',
            'status' => 'in:pending,in-progress,completed,cancelled',
            'assigned_to' => 'nullable|exists:users,id'
        ]);

        $task = Task::create($request->all());
        return response()->json($task, 201);
    }

    /**
     * Update a task
     *
     * Updates task details. Automatically sets `completed_at` when marking as completed.
     *
     * @group Task Management
     * @urlParam id integer required Task ID. Example: 1
     * @bodyParam title string Task title. Example: Feed the livestock
     * @bodyParam priority string Task priority (low, medium, high, urgent). Example: high
     * @bodyParam status string Task status (pending, in-progress, completed, cancelled). Example: completed
     * @bodyParam assigned_to integer Optional ID of the assigned user. Example: 3
     *
     * @response 200 {
     *   "id": 1,
     *   "title": "Feed the livestock",
     *   "priority": "high",
     *   "status": "completed",
     *   "assigned_to": 3,
     *   "completed_at": "2025-10-06T12:00:00Z"
     * }
     */
    public function update(Request $request, $id)
    {
        $task = Task::findOrFail($id);
        $task->update($request->all());

        if ($request->status === 'completed' && !$task->completed_at) {
            $task->completed_at = now();
            $task->save();
        }

        return response()->json($task);
    }

    /**
     * Delete a task
     *
     * Removes a task from the system.
     *
     * @group Task Management
     * @urlParam id integer required Task ID. Example: 1
     *
     * @response 200 {
     *   "message": "Task deleted successfully"
     * }
     */
    public function destroy($id)
    {
        Task::findOrFail($id)->delete();
        return response()->json(['message' => 'Task deleted successfully']);
    }
}
