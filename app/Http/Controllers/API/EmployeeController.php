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

    // ✅ Flatten nested employee + position info
    
    $formatted = $staff->map(function ($s) {
        return [
            'id' => $s->id,
            'employee_id' => $s->employee_id,
            'first_name' => $s->employee?->first_name,
            'last_name' => $s->employee?->last_name,
            'role' => $s->employee?->role,
            'contact' => $s->contact,
            'hire_date' => $s->employee?->hire_date,
            'status' => $s->status ?? $s->employee?->status,
            'position' => $s->position?->title ?? null,
            'join_date' => $s->join_date,
        ];
    });

    return response()->json([
        'data' => $formatted,
    ]);
}


   
    public function addStaff(Request $request)
    {
        $request->validate([
            // Employee details
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'hire_date' => 'required|date',
            'role' => 'required|in:admin,manager,worker',

            // Staff details
            'position_id' => 'nullable|exists:staff_positions,id',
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
            'role'=>$request->role,
            'contact'=>$request->contact,
            'join_date'   => now(),   
        ]);

        // Return only the employee in the response
        return response()->json([
            'employee' => $employee,
        ], 201);
    }


    
    public function updateStaff(Request $request, $id)
    {
        /* ---------- validate everything that can come in ---------- */
        $request->validate([
            // employee table
            'first_name' => 'sometimes|required|string|max:255',
            'last_name'  => 'sometimes|required|string|max:255',
            'hire_date'  => 'sometimes|required|date',
            'role'       => 'sometimes|required|string|max:255',
            'contact'    => 'nullable|string|max:255',

            // staff table
            'position_id' => 'sometimes|required|exists:staff_positions,id',
            'join_date'   => 'sometimes|required|date',
            'status'      => 'sometimes|required|in:active,inactive,suspended',
        ]);

        /* ---------- update staff + its employee ---------- */
        $staff = Staff::with('employee')->findOrFail($id);

        // update employee if any employee field was sent
        if ($request->hasAny(['first_name','last_name','hire_date','role','contact'])) {
            $staff->employee->update($request->only([
                'first_name','last_name','hire_date','role','contact'
            ]));
        }

        // update staff itself
        $staff->update($request->only([
            'position_id','join_date','status'
        ]));

        /* ---------- fresh load with employee ---------- */
        return response()->json($staff->load('employee'));
    }

    public function deleteStaff($id)
    {
        $staff = Staff::with('employee')->findOrFail($id);

        /* optional: also delete the employee row */
        // $staff->employee()->delete();

        /* delete the staff row */
        $staff->delete();

        return response()->json(['message' => 'Staff deleted successfully']);
    }

   
    public function staffPositions(Request $request)
    {
        $query = StaffPosition::query();

        if ($request->has('department')) {
            $query->where('department', $request->department);
        }

        $positions = $query->orderBy('title')->get();
        return response()->json($positions);
    }

   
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

    public function deleteStaffPosition($id)
    {
        $position = StaffPosition::findOrFail($id);
        $position->delete();

        return response()->json([
            'message' => 'Staff position deleted successfully.'
        ], 200);
    }

   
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
