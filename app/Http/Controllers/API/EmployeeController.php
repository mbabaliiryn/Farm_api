<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Payroll;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    /**
     * List employees
     *
     * Returns a list of employees. You can filter by status.
     *
     * @group Employee Management
     * @queryParam status string Filter employees by status. Example: active
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "first_name": "John",
     *     "last_name": "Doe",
     *     "hire_date": "2025-10-01",
     *     "role": "manager",
     *     "status": "active"
     *   }
     * ]
     */
    public function index(Request $request)
    {
        $query = Employee::query();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $employees = $query->orderBy('last_name')->get();
        return response()->json($employees);
    }

    /**
     * Store a new employee
     *
     * Adds a new employee to the system.
     *
     * @group Employee Management
     * @bodyParam first_name string required Employee's first name. Example: John
     * @bodyParam last_name string required Employee's last name. Example: Doe
     * @bodyParam hire_date date required Date of hire. Example: 2025-10-01
     * @bodyParam role string required Employee role. Must be one of: admin, manager, worker. Example: manager
     *
     * @response 201 {
     *   "id": 1,
     *   "first_name": "John",
     *   "last_name": "Doe",
     *   "hire_date": "2025-10-01",
     *   "role": "manager",
     *   "status": "active"
     * }
     */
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

    /**
     * Update an employee
     *
     * Updates an existing employee's details.
     *
     * @group Employee Management
     * @bodyParam first_name string Employee's first name. Example: John
     * @bodyParam last_name string Employee's last name. Example: Doe
     * @bodyParam hire_date date Date of hire. Example: 2025-10-01
     * @bodyParam role string Employee role. Must be one of: admin, manager, worker. Example: manager
     *
     * @response 200 {
     *   "id": 1,
     *   "first_name": "John",
     *   "last_name": "Doe",
     *   "hire_date": "2025-10-01",
     *   "role": "manager",
     *   "status": "active"
     * }
     */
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

    /**
     * Get payroll records
     *
     * Returns payroll records, optionally filtered by employee or date range.
     *
     * @group Payroll Management
     * @queryParam employee_id integer Filter payroll by employee ID. Example: 1
     * @queryParam start_date date Filter payroll from this date. Example: 2025-10-01
     * @queryParam end_date date Filter payroll up to this date. Example: 2025-10-31
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "employee_id": 1,
     *     "period_start": "2025-10-01",
     *     "period_end": "2025-10-15",
     *     "base_salary": 2000,
     *     "net_pay": 1800,
     *     "employee": {
     *       "id": 1,
     *       "first_name": "John",
     *       "last_name": "Doe"
     *     }
     *   }
     * ]
     */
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

    /**
     * Process payroll
     *
     * Creates a new payroll record for an employee.
     *
     * @group Payroll Management
     * @bodyParam employee_id integer required Employee ID. Example: 1
     * @bodyParam period_start date required Payroll period start date. Example: 2025-10-01
     * @bodyParam period_end date required Payroll period end date. Example: 2025-10-15
     * @bodyParam base_salary numeric required Base salary amount. Example: 2000
     * @bodyParam net_pay numeric required Net pay amount. Example: 1800
     *
     * @response 201 {
     *   "id": 1,
     *   "employee_id": 1,
     *   "period_start": "2025-10-01",
     *   "period_end": "2025-10-15",
     *   "base_salary": 2000,
     *   "net_pay": 1800
     * }
     */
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
