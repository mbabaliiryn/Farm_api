<?php

namespace App\Http\Controllers\API\Core;

use App\Models\Core\Payroll;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;


class PayrollController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $payrolls = Payroll::whereHas('staff', function($q) use ($user) {
            $q->where('branch_id',$user->branch_id)
              ->where('business_id',$user->business_id);
        })->with('staff','generator')->get();

        return response()->json($payrolls);
    }

    public function store(Request $request)
    {
        $request->validate([
            'staff_id'=>'required|exists:staff,id',
            'period_start'=>'required|date',
            'period_end'=>'required|date',
            'gross_pay'=>'nullable|numeric',
            'payee'=>'nullable|numeric',
            'nssf'=>'nullable|numeric',
            'net_salary'=>'required|numeric'
        ]);

        $user = Auth::user();
        $payroll = Payroll::create([
            'staff_id'=>$request->staff_id,
            'period_start'=>$request->period_start,
            'period_end'=>$request->period_end,
            'gross_pay'=>$request->gross_pay ?? 0,
            'payee'=>$request->payee ?? 0,
            'nssf'=>$request->nssf ?? 0,
            'net_salary'=>$request->net_salary,
            'generated_by'=>$user->id
        ]);

        return response()->json($payroll,201);
    }

    public function show($id)
    {
        $user = Auth::user();
        $payroll = Payroll::where('id',$id)
            ->whereHas('staff', function($q) use ($user) {
                $q->where('branch_id',$user->branch_id)
                  ->where('business_id',$user->business_id);
            })->with('staff','generator')->firstOrFail();

        return response()->json($payroll);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $payroll = Payroll::where('id',$id)
            ->whereHas('staff', function($q) use ($user) {
                $q->where('branch_id',$user->branch_id)
                  ->where('business_id',$user->business_id);
            })->firstOrFail();

        $payroll->update($request->only(['staff_id','period_start','period_end','gross_pay','payee','nssf','net_salary']));
        return response()->json($payroll);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $payroll = Payroll::where('id',$id)
            ->whereHas('staff', function($q) use ($user) {
                $q->where('branch_id',$user->branch_id)
                  ->where('business_id',$user->business_id);
            })->firstOrFail();

        $payroll->delete();
        return response()->json(['message'=>'Payroll deleted']);
    }
}