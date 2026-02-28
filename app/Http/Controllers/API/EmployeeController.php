<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;


class EmployeeController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $user = Auth::user();
        $employees = Employee::where('branch_id', $user->branch_id)
            ->where('business_id', $user->business_id)
            ->with(['attendances','payrolls'])
            ->get();
        return response()->json($employees);
    }

    public function store(Request $request)
    {
        $request->validate([
            'first_name'=>'required|string',
            'last_name'=>'required|string',
            'role'=>'required|string',
            'department'=>'nullable|string',
            'salary'=>'nullable|numeric',
            'allowances'=>'nullable|numeric',
            'bank_account'=>'nullable|string',
            'tax_id'=>'nullable|string',
            'status'=>'nullable|string'
        ]);

        $user = Auth::user();
        $employee = Employee::create([
            'user_id'=>$user->id,
            'branch_id'=>$user->branch_id,
            'business_id'=>$user->business_id,
            'first_name'=>$request->first_name,
            'last_name'=>$request->last_name,
            'role'=>$request->role,
            'department'=>$request->department,
            'salary'=>$request->salary,
            'allowances'=>$request->allowances,
            'bank_account'=>$request->bank_account,
            'tax_id'=>$request->tax_id,
            'status'=>$request->status ?? 'active'
        ]);

        return response()->json($employee,201);
    }

    public function show($id)
    {
        $user = Auth::user();
        $employee = Employee::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->with(['attendances','payrolls'])
            ->firstOrFail();
        return response()->json($employee);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $employee = Employee::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $employee->update($request->only([
            'first_name','last_name','role','department','salary','allowances','bank_account','tax_id','status'
        ]));

        return response()->json($employee);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $employee = Employee::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $employee->delete();
        return response()->json(['message'=>'Employee deleted']);
    }
}