<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;


class TaskController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $user = Auth::user();
        $tasks = Task::where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->get();
        return response()->json($tasks);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'=>'required|string',
            'description'=>'nullable|string',
            'assigned_to'=>'required|exists:users,id',
            'location_id'=>'nullable|exists:locations,id',
            'priority'=>'nullable|string',
            'status'=>'nullable|string',
            'due_date'=>'nullable|date',
            'recurrence_rule'=>'nullable|string'
        ]);

        $user = Auth::user();
        $task = Task::create([
            'user_id'=>$user->id,
            'branch_id'=>$user->branch_id,
            'business_id'=>$user->business_id,
            'title'=>$request->title,
            'description'=>$request->description,
            'assigned_to'=>$request->assigned_to,
            'location_id'=>$request->location_id,
            'priority'=>$request->priority,
            'status'=>$request->status ?? 'pending',
            'due_date'=>$request->due_date,
            'recurrence_rule'=>$request->recurrence_rule
        ]);

        return response()->json($task,201);
    }

    public function show($id)
    {
        $user = Auth::user();
        $task = Task::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        return response()->json($task);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $task = Task::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $task->update($request->only([
            'title','description','assigned_to','location_id','priority','status','due_date','recurrence_rule'
        ]));

        return response()->json($task);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $task = Task::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $task->delete();
        return response()->json(['message'=>'Task deleted']);
    }
}