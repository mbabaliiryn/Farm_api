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
            'period_start'=>'nullable|date',
            'period_end'=>'nullable|date',
            'gross_pay'=>'nullable|numeric',
            'payee'=>'nullable|numeric',
            'nssf'=>'nullable|numeric',
            'net_salary'=>'nullable|numeric',
            'addedon'=>'nullable|date'
        ]);

        $user = Auth::user();

        // Calculate net_salary if not provided
        $grossPay = $request->gross_pay ?? 0;
        $payee = $request->payee ?? 0;
        $nssf = $request->nssf ?? 0;
        $netSalary = $request->net_salary ?? ($grossPay - $payee - $nssf);

        // Fallback for period dates
        $periodStart = $request->period_start ?? $request->addedon ?? now()->startOfMonth()->toDateString();
        $periodEnd = $request->period_end ?? now()->endOfMonth()->toDateString();

        $payroll = Payroll::create([
            'staff_id'=>$request->staff_id,
            'period_start'=>$periodStart,
            'period_end'=>$periodEnd,
            'gross_pay'=>$grossPay,
            'payee'=>$payee,
            'nssf'=>$nssf,
            'net_salary'=>$netSalary,
            'generated_by'=>$user->id,
            'user_id'=>$user->id,
            'branch_id'=>$user->branch_id,
            'business_id'=>$user->business_id,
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

        $data = $request->only(['staff_id','period_start','period_end','gross_pay','payee','nssf','net_salary', 'addedon']);
        
        if (isset($data['gross_pay']) || isset($data['payee']) || isset($data['nssf']) || !isset($data['net_salary'])) {
            $grossPay = $data['gross_pay'] ?? $payroll->gross_pay;
            $payee = $data['payee'] ?? $payroll->payee;
            $nssf = $data['nssf'] ?? $payroll->nssf;
            $data['net_salary'] = $data['net_salary'] ?? ($grossPay - $payee - $nssf);
        }

        if (isset($data['addedon']) && !isset($data['period_start'])) {
            $data['period_start'] = $data['addedon'];
            unset($data['addedon']);
        }

        $payroll->update($data);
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