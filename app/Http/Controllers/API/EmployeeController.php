<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Staff;
use App\Models\StaffPosition;
use App\Models\StaffSalary;
use App\Models\StaffAdvance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    // ... existing index, store, update methods ...

    /**
     * List staff members
     *
     * Returns a list of all staff members with their positions.
     *
     * @group Staff Management
     * @queryParam position_id integer Filter staff by position ID. Example: 1
     * @queryParam status string Filter staff by status. Example: active
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "employee_id": 1,
     *     "position_id": 1,
     *     "join_date": "2025-10-01",
     *     "status": "active",
     *     "employee": {
     *       "id": 1,
     *       "first_name": "John",
     *       "last_name": "Doe"
     *     },
     *     "position": {
     *       "id": 1,
     *       "title": "Software Developer",
     *       "department": "IT"
     *     }
     *   }
     * ]
     */
    public function staff(Request $request)
    {
        $query = Staff::with(['employee', 'position']);

        if ($request->has('position_id')) {
            $query->where('position_id', $request->position_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $staff = $query->orderBy('join_date', 'desc')->get();
        return response()->json($staff);
    }

    /**
     * Add staff member
     *
     * Assigns an employee to a staff position.
     *
     * @group Staff Management
     * @bodyParam employee_id integer required Employee ID. Example: 1
     * @bodyParam position_id integer required Position ID. Example: 1
     * @bodyParam join_date date required Date when staff joined the position. Example: 2025-10-01
     * @bodyParam status string required Staff status. Must be one of: active, inactive, suspended. Example: active
     *
     * @response 201 {
     *   "id": 1,
     *   "employee_id": 1,
     *   "position_id": 1,
     *   "join_date": "2025-10-01",
     *   "status": "active"
     * }
     */
    public function addStaff(Request $request)
    {
        $request->validate([
            // Employee details
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'hire_date' => 'required|date',
            'role' => 'required|in:admin,manager,worker',

            // Staff details
            'position_id' => 'required|exists:staff_positions,id',
            'status' => 'required|in:active,inactive,suspended',
        ]);

        // Create the employee
        $employee = Employee::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'hire_date' => $request->hire_date,
            'role' => $request->role,
        ]);

        // Create the staff record linked to the employee
        Staff::create([
            'employee_id' => $employee->id,
            'position_id' => $request->position_id,
            'status' => $request->status,
            'join_date'   => now(),   
        ]);

        // Return only the employee in the response
        return response()->json([
            'employee' => $employee,
        ], 201);
    }


    /**
     * Update staff member
     *
     * Updates staff member details.
     *
     * @group Staff Management
     * @bodyParam position_id integer Position ID. Example: 1
     * @bodyParam join_date date Date when staff joined the position. Example: 2025-10-01
     * @bodyParam status string Staff status. Must be one of: active, inactive, suspended. Example: active
     *
     * @response 200 {
     *   "id": 1,
     *   "employee_id": 1,
     *   "position_id": 1,
     *   "join_date": "2025-10-01",
     *   "status": "active"
     * }
     */
    public function updateStaff(Request $request, $id)
    {
        $request->validate([
            'position_id' => 'sometimes|required|exists:staff_positions,id',
            'join_date' => 'sometimes|required|date',
            'status' => 'sometimes|required|in:active,inactive,suspended'
        ]);

        $staff = Staff::findOrFail($id);
        $staff->update($request->all());
        return response()->json($staff);
    }

    /**
     * List staff positions
     *
     * Returns a list of all staff positions.
     *
     * @group Staff Management
     * @queryParam department string Filter positions by department. Example: IT
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "title": "Software Developer",
     *     "department": "IT",
     *     "description": "Develops software applications",
     *     "base_salary": 5000,
     *     "status": "active"
     *   }
     * ]
     */
    public function staffPositions(Request $request)
    {
        $query = StaffPosition::query();

        if ($request->has('department')) {
            $query->where('department', $request->department);
        }

        $positions = $query->orderBy('title')->get();
        return response()->json($positions);
    }

    /**
     * Create staff position
     *
     * Creates a new staff position.
     *
     * @group Staff Management
     * @bodyParam title string required Position title. Example: Software Developer
     * @bodyParam department string required Department name. Example: IT
     * @bodyParam description string Position description. Example: Develops software applications
     * @bodyParam base_salary numeric required Base salary for this position. Example: 5000
     * @bodyParam status string required Position status. Must be one of: active, inactive. Example: active
     *
     * @response 201 {
     *   "id": 1,
     *   "title": "Software Developer",
     *   "department": "IT",
     *   "description": "Develops software applications",
     *   "base_salary": 5000,
     *   "status": "active"
     * }
     */
    public function createStaffPosition(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'department' => 'required|string|max:255',
            'description' => 'nullable|string',
            'base_salary' => 'required|numeric',
            'status' => 'required|in:active,inactive'
        ]);

        $position = StaffPosition::create($request->all());
        return response()->json($position, 201);
    }

    /**
     * Update staff position
     *
     * Updates an existing staff position.
     *
     * @group Staff Management
     * @bodyParam title string Position title. Example: Senior Software Developer
     * @bodyParam department string Department name. Example: IT
     * @bodyParam description string Position description. Example: Develops complex software applications
     * @bodyParam base_salary numeric Base salary for this position. Example: 7000
     * @bodyParam status string Position status. Must be one of: active, inactive. Example: active
     *
     * @response 200 {
     *   "id": 1,
     *   "title": "Senior Software Developer",
     *   "department": "IT",
     *   "description": "Develops complex software applications",
     *   "base_salary": 7000,
     *   "status": "active"
     * }
     */
    public function updateStaffPosition(Request $request, $id)
    {
        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'department' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'base_salary' => 'sometimes|required|numeric',
            'status' => 'sometimes|required|in:active,inactive'
        ]);

        $position = StaffPosition::findOrFail($id);
        $position->update($request->all());
        return response()->json($position);
    }

    /**
     * Get staff salaries
     *
     * Returns salary records for staff members.
     *
     * @group Staff Management
     * @queryParam staff_id integer Filter salaries by staff ID. Example: 1
     * @queryParam month string Filter by month (YYYY-MM). Example: 2025-10
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "staff_id": 1,
     *     "basic_salary": 5000,
     *     "allowances": 1000,
     *     "deductions": 500,
     *     "net_salary": 5500,
     *     "month": "2025-10",
     *     "status": "paid",
     *     "staff": {
     *       "id": 1,
     *       "employee": {
     *         "first_name": "John",
     *         "last_name": "Doe"
     *       },
     *       "position": {
     *         "title": "Software Developer"
     *       }
     *     }
     *   }
     * ]
     */
    public function staffSalaries(Request $request)
    {
        $query = StaffSalary::with(['staff.employee', 'staff.position']);

        if ($request->has('staff_id')) {
            $query->where('staff_id', $request->staff_id);
        }

        if ($request->has('month')) {
            $query->where('month', $request->month);
        }

        $salaries = $query->orderBy('month', 'desc')->get();
        return response()->json($salaries);
    }

    /**
     * Create staff salary
     *
     * Creates a new salary record for a staff member.
     *
     * @group Staff Management
     * @bodyParam staff_id integer required Staff ID. Example: 1
     * @bodyParam basic_salary numeric required Basic salary amount. Example: 5000
     * @bodyParam allowances numeric Allowances amount. Example: 1000
     * @bodyParam deductions numeric Deductions amount. Example: 500
     * @bodyParam net_salary numeric required Net salary amount. Example: 5500
     * @bodyParam month string required Month (YYYY-MM). Example: 2025-10
     * @bodyParam status string required Salary status. Must be one of: pending, paid, cancelled. Example: paid
     *
     * @response 201 {
     *   "id": 1,
     *   "staff_id": 1,
     *   "basic_salary": 5000,
     *   "allowances": 1000,
     *   "deductions": 500,
     *   "net_salary": 5500,
     *   "month": "2025-10",
     *   "status": "paid"
     * }
     */
    public function createStaffSalary(Request $request)
    {
        $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'basic_salary' => 'required|numeric',
            'allowances' => 'nullable|numeric',
            'deductions' => 'nullable|numeric',
            'net_salary' => 'required|numeric',
            'month' => 'required|date_format:Y-m',
            'status' => 'required|in:pending,paid,cancelled'
        ]);

        $salary = StaffSalary::create($request->all());
        return response()->json($salary, 201);
    }

    /**
     * Get staff advances
     *
     * Returns advance records for staff members.
     *
     * @group Staff Management
     * @queryParam staff_id integer Filter advances by staff ID. Example: 1
     * @queryParam status string Filter by status. Example: pending
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "staff_id": 1,
     *     "amount": 1000,
     *     "advance_date": "2025-10-15",
     *     "reason": "Emergency expenses",
     *     "repayment_months": 5,
     *     "monthly_deduction": 200,
     *     "status": "approved",
     *     "staff": {
     *       "id": 1,
     *       "employee": {
     *         "first_name": "John",
     *         "last_name": "Doe"
     *       }
     *     }
     *   }
     * ]
     */
    public function staffAdvances(Request $request)
    {
        $query = StaffAdvance::with(['staff.employee']);

        if ($request->has('staff_id')) {
            $query->where('staff_id', $request->staff_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $advances = $query->orderBy('advance_date', 'desc')->get();
        return response()->json($advances);
    }

    /**
     * Create staff advance
     *
     * Creates a new advance record for a staff member.
     *
     * @group Staff Management
     * @bodyParam staff_id integer required Staff ID. Example: 1
     * @bodyParam amount numeric required Advance amount. Example: 1000
     * @bodyParam advance_date date required Advance date. Example: 2025-10-15
     * @bodyParam reason string Reason for advance. Example: Emergency expenses
     * @bodyParam repayment_months integer Number of months for repayment. Example: 5
     * @bodyParam monthly_deduction numeric Monthly deduction amount. Example: 200
     * @bodyParam status string required Advance status. Must be one of: pending, approved, rejected, completed. Example: approved
     *
     * @response 201 {
     *   "id": 1,
     *   "staff_id": 1,
     *   "amount": 1000,
     *   "advance_date": "2025-10-15",
     *   "reason": "Emergency expenses",
     *   "repayment_months": 5,
     *   "monthly_deduction": 200,
     *   "status": "approved"
     * }
     */
    public function createStaffAdvance(Request $request)
    {
        $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'amount' => 'required|numeric',
            'advance_date' => 'required|date',
            'reason' => 'nullable|string',
            'repayment_months' => 'nullable|integer',
            'monthly_deduction' => 'nullable|numeric',
            'status' => 'required|in:pending,approved,rejected,completed'
        ]);

        $advance = StaffAdvance::create($request->all());
        return response()->json($advance, 201);
    }

    /**
     * Process staff payroll
     *
     * Processes payroll for all active staff members for a given month.
     *
     * @group Staff Management
     * @bodyParam month string required Month to process payroll for (YYYY-MM). Example: 2025-10
     * @bodyParam process_date date required Date when payroll is processed. Example: 2025-10-31
     *
     * @response 200 {
     *   "message": "Payroll processed successfully",
     *   "processed_records": 15,
     *   "total_amount": 75000,
     *   "payroll_records": [
     *     {
     *       "id": 1,
     *       "staff_id": 1,
     *       "basic_salary": 5000,
     *       "net_salary": 4800,
     *       "month": "2025-10",
     *       "status": "paid"
     *     }
     *   ]
     * }
     */
    public function processStaffPayroll(Request $request)
    {
        $request->validate([
            'month' => 'required|date_format:Y-m',
            'process_date' => 'required|date'
        ]);

        DB::beginTransaction();

        try {
            $activeStaff = Staff::with(['position', 'employee'])
                ->where('status', 'active')
                ->get();

            $processedRecords = [];
            $totalAmount = 0;

            foreach ($activeStaff as $staff) {
                // Calculate basic salary from position
                $basicSalary = $staff->position->base_salary;

                // Calculate deductions (advances, etc.)
                $monthlyDeductions = StaffAdvance::where('staff_id', $staff->id)
                    ->where('status', 'approved')
                    ->sum('monthly_deduction');

                $netSalary = $basicSalary - $monthlyDeductions;

                // Create salary record
                $salaryRecord = StaffSalary::create([
                    'staff_id' => $staff->id,
                    'basic_salary' => $basicSalary,
                    'allowances' => 0,
                    'deductions' => $monthlyDeductions,
                    'net_salary' => $netSalary,
                    'month' => $request->month,
                    'status' => 'paid'
                ]);

                $processedRecords[] = $salaryRecord;
                $totalAmount += $netSalary;
            }

            DB::commit();

            return response()->json([
                'message' => 'Payroll processed successfully',
                'processed_records' => count($processedRecords),
                'total_amount' => $totalAmount,
                'payroll_records' => $processedRecords
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Payroll processing failed: ' . $e->getMessage()
            ], 500);
        }
    }

    // ... existing payroll methods ...
}
