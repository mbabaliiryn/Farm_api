<?php

namespace App\Http\Controllers\API\Core;

use App\Models\Core\Employee;
use App\Models\Core\StaffPosition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;


class EmployeeController extends Controller
{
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
    public function staffPositions()
    {
        $user = Auth::user();
        $positions = StaffPosition::where('branch_id', $user->branch_id)
            ->where('business_id', $user->business_id)
            ->get();
        return response()->json($positions);
    }

    public function createStaffPosition(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'department' => 'nullable|string',
            'description' => 'nullable|string',
            'base_salary' => 'nullable|numeric',
            'status' => 'nullable|string'
        ]);

        $user = Auth::user();
        $position = StaffPosition::create([
            'title' => $request->title,
            'department' => $request->department,
            'description' => $request->description,
            'base_salary' => $request->base_salary,
            'status' => $request->status ?? 'active',
            'branch_id' => $user->branch_id,
            'business_id' => $user->business_id,
            'user_id' => $user->id
        ]);

        return response()->json($position, 201);
    }

    public function updateStaffPosition(Request $request, $id)
    {
        $user = Auth::user();
        $position = StaffPosition::where('id', $id)
            ->where('branch_id', $user->branch_id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $position->update($request->only(['title', 'department', 'description', 'base_salary', 'status']));
        return response()->json($position);
    }

    public function deleteStaffPosition($id)
    {
        $user = Auth::user();
        $position = StaffPosition::where('id', $id)
            ->where('branch_id', $user->branch_id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();
        
        $position->delete();
        return response()->json(['message' => 'Position deleted']);
    }

    // Staff Advances
    public function staffAdvances()
    {
        $user = Auth::user();
        $advances = \App\Models\Core\StaffAdvance::with('staff')->whereHas('staff', function ($q) use ($user) {
            $q->where('branch_id', $user->branch_id)->where('business_id', $user->business_id);
        })->get();
        return response()->json($advances);
    }

    public function createStaffAdvance(Request $request)
    {
        $request->validate([
            'staff_id' => 'required',
            'amount' => 'required',
        ]);
        
        $user = Auth::user();
        $advance = \App\Models\Core\StaffAdvance::create([
            'staff_id' => $request->employeeId ?? $request->staff_id,
            'amount' => str_replace(',', '', $request->amount),
            'advance_date' => $request->advance_date ?? now()->toDateString(),
            'reason' => $request->reason,
            'repayment_months' => $request->repayment_months ?? 1,
            'monthly_deduction' => $request->monthly_deduction ?? str_replace(',', '', $request->amount),
            'status' => $request->status ?? 'active',
            'business_id' => $user->business_id,
            'branch_id' => $user->branch_id,
            'user_id' => $user->id,
        ]);
        
        return response()->json($advance, 201);
    }

    public function updateStaffAdvance(Request $request, $id)
    {
        $advance = \App\Models\Core\StaffAdvance::findOrFail($id);
        
        $data = $request->all();
        if(isset($data['amount'])) $data['amount'] = str_replace(',', '', $data['amount']);
        if(isset($data['monthly_deduction'])) $data['monthly_deduction'] = str_replace(',', '', $data['monthly_deduction']);
        if(isset($data['employeeId'])) $data['staff_id'] = $data['employeeId'];

        $advance->update($data);
        
        return response()->json($advance);
    }

    public function deleteStaffAdvance($id)
    {
        \App\Models\Core\StaffAdvance::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }

    // Allowance Payments
    public function allowancePayments()
    {
        $user = Auth::user();
        $allowances = \App\Models\Core\AllowancePayment::with('staff')->whereHas('staff', function ($q) use ($user) {
            $q->where('branch_id', $user->branch_id)->where('business_id', $user->business_id);
        })->get();
        return response()->json($allowances);
    }

    public function createAllowancePayment(Request $request)
    {
        $request->validate([
            'staff_id' => 'required',
            'amount_disbursed' => 'required',
        ]);
        
        $user = Auth::user();
        $monthYear = $request->type ?? $request->month_year ?? date('Y-m-01');
        if (strlen($monthYear) == 7) {
            $monthYear = $monthYear . '-01';
        }

        $allowance = \App\Models\Core\AllowancePayment::create([
            'staff_id' => $request->employeeId ?? $request->staff_id,
            'amount_disbursed' => str_replace(',', '', $request->amount ?? $request->amount_disbursed),
            'month_year' => $monthYear,
            'disbursed_on' => $request->disbursed_on ?? now()->toDateString(),
            'payment_method' => $request->payment_method ?? 'Cash',
            'business_id' => $user->business_id,
            'branch_id' => $user->branch_id,
            'user_id' => $user->id,
        ]);
        
        return response()->json($allowance, 201);
    }

    public function updateAllowancePayment(Request $request, $id)
    {
        $allowance = \App\Models\Core\AllowancePayment::findOrFail($id);
        
        $data = $request->all();
        if(isset($data['amount'])) {
            $data['amount_disbursed'] = str_replace(',', '', $data['amount']);
        }
        if(isset($data['type'])) {
            $monthYear = $data['type'];
            if (strlen($monthYear) == 7) $monthYear = $monthYear . '-01';
            $data['month_year'] = $monthYear;
        }
        if(isset($data['employeeId'])) $data['staff_id'] = $data['employeeId'];
        
        $allowance->update($data);
        
        return response()->json($allowance);
    }

    public function deleteAllowancePayment($id)
    {
        \App\Models\Core\AllowancePayment::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }
}