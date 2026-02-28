<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;


class AttendanceController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }
    public function index()
    {
        $user = Auth::user();
        $attendances = Attendance::whereHas('employee', function($q) use ($user) {
            $q->where('branch_id',$user->branch_id)
              ->where('business_id',$user->business_id);
        })->with('employee')->get();

        return response()->json($attendances);
    }

    public function store(Request $request)
    {
        $request->validate([
            'employee_id'=>'required|exists:employees,id',
            'date'=>'required|date',
            'check_in'=>'nullable|date_format:H:i:s',
            'check_out'=>'nullable|date_format:H:i:s',
            'hours_worked'=>'nullable|numeric'
        ]);

        $user = Auth::user();
        $attendance = Attendance::create([
            'employee_id'=>$request->employee_id,
            'date'=>$request->date,
            'check_in'=>$request->check_in,
            'check_out'=>$request->check_out,
            'hours_worked'=>$request->hours_worked
        ]);

        return response()->json($attendance,201);
    }

    public function show($id)
    {
        $user = Auth::user();
        $attendance = Attendance::where('id',$id)
            ->whereHas('employee', function($q) use ($user) {
                $q->where('branch_id',$user->branch_id)
                  ->where('business_id',$user->business_id);
            })->with('employee')->firstOrFail();

        return response()->json($attendance);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $attendance = Attendance::where('id',$id)
            ->whereHas('employee', function($q) use ($user) {
                $q->where('branch_id',$user->branch_id)
                  ->where('business_id',$user->business_id);
            })->firstOrFail();

        $attendance->update($request->only(['employee_id','date','check_in','check_out','hours_worked']));
        return response()->json($attendance);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $attendance = Attendance::where('id',$id)
            ->whereHas('employee', function($q) use ($user) {
                $q->where('branch_id',$user->branch_id)
                  ->where('business_id',$user->business_id);
            })->firstOrFail();

        $attendance->delete();
        return response()->json(['message'=>'Attendance deleted']);
    }
}