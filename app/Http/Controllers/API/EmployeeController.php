<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Payroll;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $query = Employee::query();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $employees = $query->orderBy('last_name')->get();
        return response()->json($employees);
    }

    public function store(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'hire_date' => 'required|date',
            'role' => 'required|in:admin,manager,worker'
        ]);

        $employee = Employee::create($request->all());
        return response()->json($employee, 201);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'first_name' => 'sometimes|required|string|max:255',
            'last_name' => 'sometimes|required|string|max:255',
            'hire_date' => 'sometimes|required|date',
            'role' => 'sometimes|required|in:admin,manager,worker'
        ]);

        $employee = Employee::findOrFail($id);
        $employee->update($request->all());
        return response()->json($employee);
    }

    public function payroll(Request $request)
    {
        $query = Payroll::with('employee');

        if ($request->has('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->where('period_start', '>=', $request->start_date)
                  ->where('period_end', '<=', $request->end_date);
        }

        $payroll = $query->orderBy('created_at', 'desc')->get();
        return response()->json($payroll);
    }

    public function processPayroll(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'period_start' => 'required|date',
            'period_end' => 'required|date',
            'base_salary' => 'required|numeric',
            'net_pay' => 'required|numeric'
        ]);

        $payroll = Payroll::create($request->all());
        return response()->json($payroll, 201);
    }
}
