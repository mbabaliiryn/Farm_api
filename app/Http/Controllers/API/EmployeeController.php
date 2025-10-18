<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Staff;
use App\Models\StaffPosition;
use App\Models\StaffSalary;
use App\Models\StaffAdvance;
use App\Models\AllowancePayment;
use App\Models\SalaryAdvancePayment;
use App\Models\SalaryPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

    // Allowance Payments
    /**
     * Get allowance payments
     *
     * Retrieve a list of all allowance payments with optional filtering.
     *
     * @group Allowance Payments
     *
     * @queryParam staff_id integer Filter by staff ID. Example: 1
     * @queryParam month_year string Filter by month and year. Example: 2025-10
     * @queryParam payment_method string Filter by payment method. Example: Bank Transfer
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "staff_id": 1,
     *       "staff_name": "John Doe",
     *       "amount_disbursed": "5000.00",
     *       "month_year": "2025-10",
     *       "disbursed_on": "2025-10-18",
     *       "payment_method": "Bank Transfer",
     *       "created_at": "2025-10-18 10:30:00"
     *     }
     *   ]
     * }
     */
    public function allowancePayments(Request $request)
    {
        $query = AllowancePayment::with(['staff.employee']);

        if ($request->has('staff_id')) {
            $query->where('staff_id', $request->staff_id);
        }

        if ($request->has('month_year')) {
            $query->where('month_year', $request->month_year);
        }

        if ($request->has('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        $payments = $query->orderBy('disbursed_on', 'desc')->get();

        // Format the response
        $formatted = $payments->map(function ($payment) {
            return [
                'id' => $payment->id,
                'staff_id' => $payment->staff_id,
                'staff_name' => $payment->staff->employee->first_name . ' ' . $payment->staff->employee->last_name,
                'amount_disbursed' => $payment->amount_disbursed,
                'month_year' => $payment->month_year,
                'disbursed_on' => $payment->disbursed_on->format('Y-m-d'),
                'payment_method' => $payment->payment_method,
                'created_at' => $payment->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json(['data' => $formatted]);
    }

    /**
     * Create allowance payment
     *
     * Create a new allowance payment record.
     *
     * @group Allowance Payments
     *
     * @bodyParam staff_id integer required The staff ID. Example: 1
     * @bodyParam amount_disbursed numeric required The amount disbursed. Example: 5000.00
     * @bodyParam month_year string required Month and year. Example: 2025-10
     * @bodyParam disbursed_on date required Date of disbursement. Example: 2025-10-18
     * @bodyParam payment_method string required Payment method. Example: Bank Transfer
     *
     * @response 201 {
     *   "message": "Allowance payment created successfully",
     *   "data": {
     *     "id": 1,
     *     "staff_id": 1,
     *     "amount_disbursed": "5000.00",
     *     "month_year": "2025-10",
     *     "disbursed_on": "2025-10-18",
     *     "payment_method": "Bank Transfer"
     *   }
     * }
     */
    public function createAllowancePayment(Request $request)
    {
        $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'amount_disbursed' => 'required|numeric|min:0',
            'month_year' => 'required|string',
            'disbursed_on' => 'required|date',
            'payment_method' => 'required|string|max:255',
        ]);

        $payment = AllowancePayment::create($request->all());

        return response()->json([
            'message' => 'Allowance payment created successfully',
            'data' => $payment->load('staff.employee')
        ], 201);
    }

    /**
     * Update allowance payment
     *
     * Update an existing allowance payment record.
     *
     * @group Allowance Payments
     *
     * @urlParam id integer required The allowance payment ID. Example: 1
     * @bodyParam staff_id integer The staff ID. Example: 1
     * @bodyParam amount_disbursed numeric The amount disbursed. Example: 5500.00
     * @bodyParam month_year string Month and year. Example: 2025-10
     * @bodyParam disbursed_on date Date of disbursement. Example: 2025-10-18
     * @bodyParam payment_method string Payment method. Example: Cash
     *
     * @response 200 {
     *   "message": "Allowance payment updated successfully",
     *   "data": {
     *     "id": 1,
     *     "staff_id": 1,
     *     "amount_disbursed": "5500.00"
     *   }
     * }
     */
    public function updateAllowancePayment(Request $request, $id)
    {
        $request->validate([
            'staff_id' => 'sometimes|required|exists:staff,id',
            'amount_disbursed' => 'sometimes|required|numeric|min:0',
            'month_year' => 'sometimes|required|string',
            'disbursed_on' => 'sometimes|required|date',
            'payment_method' => 'sometimes|required|string|max:255',
        ]);

        $payment = AllowancePayment::findOrFail($id);
        $payment->update($request->all());

        return response()->json([
            'message' => 'Allowance payment updated successfully',
            'data' => $payment->load('staff.employee')
        ]);
    }

    /**
     * Delete allowance payment
     *
     * Delete an allowance payment record.
     *
     * @group Allowance Payments
     *
     * @urlParam id integer required The allowance payment ID. Example: 1
     *
     * @response 200 {
     *   "message": "Allowance payment deleted successfully"
     * }
     */
    public function deleteAllowancePayment($id)
    {
        $payment = AllowancePayment::findOrFail($id);
        $payment->delete();

        return response()->json([
            'message' => 'Allowance payment deleted successfully'
        ]);
    }

    // Salary Advance Payments
    /**
     * Get salary advance payments
     *
     * Retrieve a list of all salary advance payments with optional filtering.
     *
     * @group Salary Advance Payments
     *
     * @queryParam staff_id integer Filter by staff ID. Example: 1
     * @queryParam month_year string Filter by month and year. Example: 2025-10
     * @queryParam payment_method string Filter by payment method. Example: Cash
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "staff_id": 1,
     *       "staff_name": "John Doe",
     *       "amount_disbursed": "10000.00",
     *       "month_year": "2025-10",
     *       "disbursed_on": "2025-10-18",
     *       "payment_method": "Cash",
     *       "created_at": "2025-10-18 10:30:00"
     *     }
     *   ]
     * }
     */
    public function salaryAdvancePayments(Request $request)
    {
        $query = SalaryAdvancePayment::with(['staff.employee']);

        if ($request->has('staff_id')) {
            $query->where('staff_id', $request->staff_id);
        }

        if ($request->has('month_year')) {
            $query->where('month_year', $request->month_year);
        }

        if ($request->has('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        $payments = $query->orderBy('disbursed_on', 'desc')->get();

        // Format the response
        $formatted = $payments->map(function ($payment) {
            return [
                'id' => $payment->id,
                'staff_id' => $payment->staff_id,
                'staff_name' => $payment->staff->employee->first_name . ' ' . $payment->staff->employee->last_name,
                'amount_disbursed' => $payment->amount_disbursed,
                'month_year' => $payment->month_year,
                'disbursed_on' => $payment->disbursed_on->format('Y-m-d'),
                'payment_method' => $payment->payment_method,
                'created_at' => $payment->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json(['data' => $formatted]);
    }

    /**
     * Create salary advance payment
     *
     * Create a new salary advance payment record.
     *
     * @group Salary Advance Payments
     *
     * @bodyParam staff_id integer required The staff ID. Example: 1
     * @bodyParam amount_disbursed numeric required The amount disbursed. Example: 10000.00
     * @bodyParam month_year string required Month and year. Example: 2025-10
     * @bodyParam disbursed_on date required Date of disbursement. Example: 2025-10-18
     * @bodyParam payment_method string required Payment method. Example: Cash
     *
     * @response 201 {
     *   "message": "Salary advance payment created successfully",
     *   "data": {
     *     "id": 1,
     *     "staff_id": 1,
     *     "amount_disbursed": "10000.00"
     *   }
     * }
     */
    public function createSalaryAdvancePayment(Request $request)
    {
        $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'amount_disbursed' => 'required|numeric|min:0',
            'month_year' => 'required|string',
            'disbursed_on' => 'required|date',
            'payment_method' => 'required|string|max:255',
        ]);

        $payment = SalaryAdvancePayment::create($request->all());

        return response()->json([
            'message' => 'Salary advance payment created successfully',
            'data' => $payment->load('staff.employee')
        ], 201);
    }

    /**
     * Update salary advance payment
     *
     * Update an existing salary advance payment record.
     *
     * @group Salary Advance Payments
     *
     * @urlParam id integer required The salary advance payment ID. Example: 1
     * @bodyParam staff_id integer The staff ID. Example: 1
     * @bodyParam amount_disbursed numeric The amount disbursed. Example: 12000.00
     * @bodyParam month_year string Month and year. Example: 2025-10
     * @bodyParam disbursed_on date Date of disbursement. Example: 2025-10-18
     * @bodyParam payment_method string Payment method. Example: Bank Transfer
     *
     * @response 200 {
     *   "message": "Salary advance payment updated successfully"
     * }
     */
    public function updateSalaryAdvancePayment(Request $request, $id)
    {
        $request->validate([
            'staff_id' => 'sometimes|required|exists:staff,id',
            'amount_disbursed' => 'sometimes|required|numeric|min:0',
            'month_year' => 'sometimes|required|string',
            'disbursed_on' => 'sometimes|required|date',
            'payment_method' => 'sometimes|required|string|max:255',
        ]);

        $payment = SalaryAdvancePayment::findOrFail($id);
        $payment->update($request->all());

        return response()->json([
            'message' => 'Salary advance payment updated successfully',
            'data' => $payment->load('staff.employee')
        ]);
    }

    /**
     * Delete salary advance payment
     *
     * Delete a salary advance payment record.
     *
     * @group Salary Advance Payments
     *
     * @urlParam id integer required The salary advance payment ID. Example: 1
     *
     * @response 200 {
     *   "message": "Salary advance payment deleted successfully"
     * }
     */
    public function deleteSalaryAdvancePayment($id)
    {
        $payment = SalaryAdvancePayment::findOrFail($id);
        $payment->delete();

        return response()->json([
            'message' => 'Salary advance payment deleted successfully'
        ]);
    }

    // Salary Payments
    /**
     * Get salary payments
     *
     * Retrieve a list of all salary payments with optional filtering.
     *
     * @group Salary Payments
     *
     * @queryParam staff_id integer Filter by staff ID. Example: 1
     * @queryParam month_year string Filter by month and year. Example: 2025-10
     * @queryParam payment_type string Filter by payment type (single, bulk). Example: bulk
     * @queryParam batch_id string Filter by batch ID. Example: uuid-string
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "staff_id": 1,
     *       "staff_name": "John Doe",
     *       "payment_type": "single",
     *       "amount": "50000.00",
     *       "month_year": "2025-10",
     *       "disbursed_on": "2025-10-18",
     *       "payment_method": "Bank Transfer",
     *       "batch_id": null
     *     }
     *   ]
     * }
     */
    public function salaryPayments(Request $request)
    {
        $query = SalaryPayment::with(['staff.employee', 'staff.position']);

        if ($request->has('staff_id')) {
            $query->where('staff_id', $request->staff_id);
        }

        if ($request->has('month_year')) {
            $query->where('month_year', $request->month_year);
        }

        if ($request->has('payment_type')) {
            $query->where('payment_type', $request->payment_type);
        }

        if ($request->has('batch_id')) {
            $query->where('batch_id', $request->batch_id);
        }

        $payments = $query->orderBy('disbursed_on', 'desc')->get();

        // Format the response
        $formatted = $payments->map(function ($payment) {
            return [
                'id' => $payment->id,
                'staff_id' => $payment->staff_id,
                'staff_name' => $payment->staff->employee->first_name . ' ' . $payment->staff->employee->last_name,
                'payment_type' => $payment->payment_type,
                'amount' => $payment->amount,
                'month_year' => $payment->month_year,
                'disbursed_on' => $payment->disbursed_on->format('Y-m-d'),
                'payment_method' => $payment->payment_method,
                'batch_id' => $payment->batch_id,
                'created_at' => $payment->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json(['data' => $formatted]);
    }

    /**
     * Create salary payment
     *
     * Create a new salary payment record (single or bulk).
     *
     * @group Salary Payments
     *
     * @bodyParam payment_type string required Payment type: single or bulk. Example: single
     * @bodyParam staff_id integer required if payment_type is single. The staff ID. Example: 1
     * @bodyParam staff_ids array required if payment_type is bulk. Array of staff IDs. Example: [1,2,3]
     * @bodyParam amount numeric required if payment_type is single. Amount for single payment. Example: 50000.00
     * @bodyParam month_year string required Month and year. Example: 2025-10
     * @bodyParam disbursed_on date required Date of disbursement. Example: 2025-10-18
     * @bodyParam payment_method string required Payment method. Example: Bank Transfer
     *
     * @response 201 {
     *   "message": "Salary payment created successfully",
     *   "data": {
     *     "id": 1,
     *     "staff_id": 1,
     *     "payment_type": "single",
     *     "amount": "50000.00"
     *   }
     * }
     */
    public function createSalaryPayment(Request $request)
    {
        $request->validate([
            'payment_type' => 'required|in:single,bulk',
            'month_year' => 'required|string',
            'disbursed_on' => 'required|date',
            'payment_method' => 'required|string|max:255',
            'staff_ids' => 'required_if:payment_type,bulk|array',
            'staff_ids.*' => 'exists:staff,id',
            'staff_id' => 'required_if:payment_type,single|exists:staff,id',
            'amount' => 'required_if:payment_type,single|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            $payments = [];

            if ($request->payment_type === 'bulk') {
                // Generate batch ID for bulk payments
                $batchId = Str::uuid()->toString();

                foreach ($request->staff_ids as $staffId) {
                    // Get staff with position to determine salary
                    $staff = Staff::with('position')->findOrFail($staffId);
                    $amount = $staff->position->base_salary ?? 0;

                    $payment = SalaryPayment::create([
                        'staff_id' => $staffId,
                        'payment_type' => 'bulk',
                        'month_year' => $request->month_year,
                        'disbursed_on' => $request->disbursed_on,
                        'payment_method' => $request->payment_method,
                        'amount' => $amount,
                        'batch_id' => $batchId,
                    ]);

                    $payments[] = $payment->load('staff.employee');
                }

                DB::commit();

                return response()->json([
                    'message' => 'Bulk salary payments created successfully',
                    'data' => $payments,
                    'batch_id' => $batchId,
                    'total_staff' => count($payments)
                ], 201);
            } else {
                // Single payment
                $payment = SalaryPayment::create([
                    'staff_id' => $request->staff_id,
                    'payment_type' => 'single',
                    'month_year' => $request->month_year,
                    'disbursed_on' => $request->disbursed_on,
                    'payment_method' => $request->payment_method,
                    'amount' => $request->amount,
                    'batch_id' => null,
                ]);

                DB::commit();

                return response()->json([
                    'message' => 'Salary payment created successfully',
                    'data' => $payment->load('staff.employee')
                ], 201);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to create salary payment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update salary payment
     *
     * Update an existing salary payment record.
     *
     * @group Salary Payments
     *
     * @urlParam id integer required The salary payment ID. Example: 1
     * @bodyParam staff_id integer The staff ID. Example: 1
     * @bodyParam payment_type string Payment type. Example: single
     * @bodyParam amount numeric Payment amount. Example: 55000.00
     * @bodyParam month_year string Month and year. Example: 2025-10
     * @bodyParam disbursed_on date Date of disbursement. Example: 2025-10-18
     * @bodyParam payment_method string Payment method. Example: Cash
     *
     * @response 200 {
     *   "message": "Salary payment updated successfully"
     * }
     */
    public function updateSalaryPayment(Request $request, $id)
    {
        $request->validate([
            'staff_id' => 'sometimes|required|exists:staff,id',
            'payment_type' => 'sometimes|required|in:single,bulk',
            'month_year' => 'sometimes|required|string',
            'disbursed_on' => 'sometimes|required|date',
            'payment_method' => 'sometimes|required|string|max:255',
            'amount' => 'sometimes|required|numeric|min:0',
        ]);

        $payment = SalaryPayment::findOrFail($id);
        $payment->update($request->all());

        return response()->json([
            'message' => 'Salary payment updated successfully',
            'data' => $payment->load('staff.employee')
        ]);
    }

    /**
     * Delete salary payment
     *
     * Delete a single salary payment record.
     *
     * @group Salary Payments
     *
     * @urlParam id integer required The salary payment ID. Example: 1
     *
     * @response 200 {
     *   "message": "Salary payment deleted successfully"
     * }
     */
    public function deleteSalaryPayment($id)
    {
        $payment = SalaryPayment::findOrFail($id);
        $payment->delete();

        return response()->json([
            'message' => 'Salary payment deleted successfully'
        ]);
    }

    /**
     * Delete salary payment batch
     *
     * Delete an entire batch of salary payments.
     *
     * @group Salary Payments
     *
     * @urlParam batchId string required The batch ID. Example: uuid-string
     *
     * @response 200 {
     *   "message": "Salary payment batch deleted successfully",
     *   "deleted_count": 5
     * }
     */
    public function deleteSalaryPaymentBatch($batchId)
    {
        $payments = SalaryPayment::where('batch_id', $batchId)->get();

        if ($payments->isEmpty()) {
            return response()->json([
                'error' => 'Batch not found'
            ], 404);
        }

        SalaryPayment::where('batch_id', $batchId)->delete();

        return response()->json([
            'message' => 'Salary payment batch deleted successfully',
            'deleted_count' => $payments->count()
        ]);
    }

    // Payroll Management
    /**
     * Get payroll records
     *
     * Retrieve a list of all payroll records with optional filtering.
     *
     * @group Payroll Management
     *
     * @queryParam staff_id integer Filter by staff ID. Example: 1
     * @queryParam status string Filter by status (pending, paid, cancelled). Example: paid
     * @queryParam period_start date Filter by period start date. Example: 2025-10-01
     * @queryParam period_end date Filter by period end date. Example: 2025-10-31
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "staff": "Joanne",
     *       "staff_id": 32,
     *       "gross_pay": "960,000",
     *       "payee": "190,000",
     *       "nssf": "48,000",
     *       "base_salary": "720,000",
     *       "bonuses": "0",
     *       "deductions": "0",
     *       "net_pay": "722,000",
     *       "user": "Nansubuga Joan",
     *       "status": "paid",
     *       "period_start": "2024-12-01",
     *       "period_end": "2024-12-31",
     *       "payment_date": "2024-12-10",
     *       "addedon": "2024-12-10 09:08:13 am"
     *     }
     *   ]
     * }
     */
    public function payrolls(Request $request)
    {
        $query = Payroll::with(['staff.employee', 'staff.position', 'user']);

        if ($request->has('staff_id')) {
            $query->where('staff_id', $request->staff_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('period_start')) {
            $query->where('period_start', '>=', $request->period_start);
        }

        if ($request->has('period_end')) {
            $query->where('period_end', '<=', $request->period_end);
        }

        $payrolls = $query->orderBy('created_at', 'desc')->get();

        // Format the response to match the required structure
        $formatted = $payrolls->map(function ($payroll) {
            return [
                'id' => $payroll->id,
                'staff' => $payroll->staff ? $payroll->staff->employee->first_name . ' ' . $payroll->staff->employee->last_name : 'N/A',
                'staff_id' => $payroll->staff_id,
                'gross_pay' => number_format($payroll->gross_pay, 0),
                'payee' => number_format($payroll->payee, 0),
                'nssf' => number_format($payroll->nssf, 0),
                'base_salary' => number_format($payroll->base_salary, 0),
                'bonuses' => number_format($payroll->bonuses, 0),
                'deductions' => number_format($payroll->deductions, 0),
                'net_pay' => number_format($payroll->net_pay, 0),
                'user' => $payroll->user ? $payroll->user->name : 'N/A',
                'status' => $payroll->status,
                'period_start' => $payroll->period_start->format('Y-m-d'),
                'period_end' => $payroll->period_end->format('Y-m-d'),
                'payment_date' => $payroll->payment_date ? $payroll->payment_date->format('Y-m-d') : null,
                'addedon' => $payroll->created_at->format('Y-m-d h:i:s a'),
            ];
        });

        return response()->json(['data' => $formatted]);
    }

    /**
     * Create payroll record
     *
     * Create a new payroll record for a staff member.
     *
     * @group Payroll Management
     *
     * @bodyParam staff_id integer required The staff ID. Example: 32
     * @bodyParam period_start date required Period start date. Example: 2024-12-01
     * @bodyParam period_end date required Period end date. Example: 2024-12-31
     * @bodyParam base_salary numeric required Base salary amount. Example: 720000
     * @bodyParam gross_pay numeric required Gross pay amount. Example: 960000
     * @bodyParam payee numeric PAYEE (tax) amount. Example: 190000
     * @bodyParam nssf numeric NSSF amount. Example: 48000
     * @bodyParam bonuses numeric Bonuses amount. Example: 0
     * @bodyParam deductions numeric Deductions amount. Example: 0
     * @bodyParam net_pay numeric required Net pay amount. Example: 722000
     * @bodyParam payment_date date Payment date. Example: 2024-12-10
     * @bodyParam payment_method string Payment method. Example: Bank Transfer
     * @bodyParam status string required Status (pending, paid, cancelled). Example: paid
     *
     * @response 201 {
     *   "message": "Payroll record created successfully",
     *   "data": {
     *     "id": 1,
     *     "staff_id": 32,
     *     "gross_pay": "960000.00",
     *     "payee": "190000.00",
     *     "nssf": "48000.00",
     *     "net_pay": "722000.00"
     *   }
     * }
     */
    public function createPayroll(Request $request)
    {
        $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after:period_start',
            'base_salary' => 'required|numeric|min:0',
            'gross_pay' => 'required|numeric|min:0',
            'payee' => 'nullable|numeric|min:0',
            'nssf' => 'nullable|numeric|min:0',
            'bonuses' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'net_pay' => 'required|numeric|min:0',
            'payment_date' => 'nullable|date',
            'payment_method' => 'nullable|string',
            'status' => 'required|in:pending,paid,cancelled',
        ]);

        $payroll = Payroll::create([
            'staff_id' => $request->staff_id,
            'period_start' => $request->period_start,
            'period_end' => $request->period_end,
            'base_salary' => $request->base_salary,
            'gross_pay' => $request->gross_pay,
            'payee' => $request->payee ?? 0,
            'nssf' => $request->nssf ?? 0,
            'bonuses' => $request->bonuses ?? 0,
            'deductions' => $request->deductions ?? 0,
            'net_pay' => $request->net_pay,
            'payment_date' => $request->payment_date,
            'payment_method' => $request->payment_method,
            'status' => $request->status,
            'user_id' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Payroll record created successfully',
            'data' => $payroll->load(['staff.employee', 'user'])
        ], 201);
    }

    /**
     * Update payroll record
     *
     * Update an existing payroll record.
     *
     * @group Payroll Management
     *
     * @urlParam id integer required The payroll record ID. Example: 1
     * @bodyParam staff_id integer The staff ID. Example: 32
     * @bodyParam period_start date Period start date. Example: 2024-12-01
     * @bodyParam period_end date Period end date. Example: 2024-12-31
     * @bodyParam base_salary numeric Base salary amount. Example: 720000
     * @bodyParam gross_pay numeric Gross pay amount. Example: 960000
     * @bodyParam payee numeric PAYEE (tax) amount. Example: 190000
     * @bodyParam nssf numeric NSSF amount. Example: 48000
     * @bodyParam bonuses numeric Bonuses amount. Example: 0
     * @bodyParam deductions numeric Deductions amount. Example: 0
     * @bodyParam net_pay numeric Net pay amount. Example: 722000
     * @bodyParam payment_date date Payment date. Example: 2024-12-10
     * @bodyParam payment_method string Payment method. Example: Bank Transfer
     * @bodyParam status string Status (pending, paid, cancelled). Example: paid
     *
     * @response 200 {
     *   "message": "Payroll record updated successfully"
     * }
     */
    public function updatePayroll(Request $request, $id)
    {
        $request->validate([
            'staff_id' => 'sometimes|required|exists:staff,id',
            'period_start' => 'sometimes|required|date',
            'period_end' => 'sometimes|required|date',
            'base_salary' => 'sometimes|required|numeric|min:0',
            'gross_pay' => 'sometimes|required|numeric|min:0',
            'payee' => 'nullable|numeric|min:0',
            'nssf' => 'nullable|numeric|min:0',
            'bonuses' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'net_pay' => 'sometimes|required|numeric|min:0',
            'payment_date' => 'nullable|date',
            'payment_method' => 'nullable|string',
            'status' => 'sometimes|required|in:pending,paid,cancelled',
        ]);

        $payroll = Payroll::findOrFail($id);
        $payroll->update($request->all());

        return response()->json([
            'message' => 'Payroll record updated successfully',
            'data' => $payroll->load(['staff.employee', 'user'])
        ]);
    }

    /**
     * Delete payroll record
     *
     * Delete a payroll record.
     *
     * @group Payroll Management
     *
     * @urlParam id integer required The payroll record ID. Example: 1
     *
     * @response 200 {
     *   "message": "Payroll record deleted successfully"
     * }
     */
    public function deletePayroll($id)
    {
        $payroll = Payroll::findOrFail($id);
        $payroll->delete();

        return response()->json([
            'message' => 'Payroll record deleted successfully'
        ]);
    }

    // ... existing payroll methods ...
}
