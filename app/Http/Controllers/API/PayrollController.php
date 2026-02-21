<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;


class PayrollController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $user = Auth::user();
        $payrolls = Payroll::whereHas('employee', function($q) use ($user) {
            $q->where('branch_id',$user->branch_id)
              ->where('business_id',$user->business_id);
        })->with('employee','generator')->get();

        return response()->json($payrolls);
    }

    public function store(Request $request)
    {
        $request->validate([
            'employee_id'=>'required|exists:employees,id',
            'period_start'=>'required|date',
            'period_end'=>'required|date',
            'gross_salary'=>'required|numeric',
            'deductions'=>'nullable|numeric',
            'net_salary'=>'required|numeric'
        ]);

        $user = Auth::user();
        $payroll = Payroll::create([
            'employee_id'=>$request->employee_id,
            'period_start'=>$request->period_start,
            'period_end'=>$request->period_end,
            'gross_salary'=>$request->gross_salary,
            'deductions'=>$request->deductions ?? 0,
            'net_salary'=>$request->net_salary,
            'generated_by'=>$user->id
        ]);

        return response()->json($payroll,201);
    }

    public function show($id)
    {
        $user = Auth::user();
        $payroll = Payroll::where('id',$id)
            ->whereHas('employee', function($q) use ($user) {
                $q->where('branch_id',$user->branch_id)
                  ->where('business_id',$user->business_id);
            })->with('employee','generator')->firstOrFail();

        return response()->json($payroll);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $payroll = Payroll::where('id',$id)
            ->whereHas('employee', function($q) use ($user) {
                $q->where('branch_id',$user->branch_id)
                  ->where('business_id',$user->business_id);
            })->firstOrFail();

        $payroll->update($request->only(['employee_id','period_start','period_end','gross_salary','deductions','net_salary']));
        return response()->json($payroll);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $payroll = Payroll::where('id',$id)
            ->whereHas('employee', function($q) use ($user) {
                $q->where('branch_id',$user->branch_id)
                  ->where('business_id',$user->business_id);
            })->firstOrFail();

        $payroll->delete();
        return response()->json(['message'=>'Payroll deleted']);
    }
}