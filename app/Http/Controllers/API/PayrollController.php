<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\StaffPayrollResource;
use App\Models\Payroll;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayrollController extends Controller
{

    public  $functionmaster;
    // public function __construct(){Payroll
    //   $this->functionmaster  = new FunctionController();
    // }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $payroll_lists = Payroll::where(['branch_id' => Auth::user()->branch_id, 'status' => 1])->get();
        return StaffPayrollResource::collection($payroll_lists);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validate request - 'staff' field can be name or ID
        $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'gross_pay' => 'required|numeric|min:0',
            'payee' => 'nullable|numeric|min:0',
            'nssf' => 'nullable|numeric|min:0',
        ], [
            'staff_id.required' => 'The staff ID field is required.',
            'staff_id.exists' => 'The selected staff does not exist.',
            'gross_pay.required' => 'The gross pay field is required.',
            'gross_pay.numeric' => 'The gross pay must be a number.',
            'gross_pay.min' => 'The gross pay must be at least 0.',
        ]);

        $user = Auth::user();

        $staffId = $request->staff_id;

        // Optional: Warn if user doesn't have business/branch setup
        // These fields are nullable but recommended for proper organization
        if (!$user->business_id || !$user->branch_id) {
            Log::warning('Payroll created without business_id or branch_id', [
                'user_id' => $user->id,
                'staff_id' => $staffId
            ]);
        }
        DB::transaction(function () use ($request, $user, $staffId) {
            $gross_pay = str_replace(",", "", $request->gross_pay);

            // Handle PAYE (payee) - can be either a flag (0/1) or pre-calculated amount
            $payee_input = $request->payee ?? 0;
            $paye = 0;

            // If payee is 0 or 1, treat as flag and calculate
            // If payee > 1, treat as pre-calculated amount
            if ($payee_input == 1) {
                // Calculate PAYE based on Kenyan tax brackets
                if ($gross_pay > 10000000) {
                    $taxable = $gross_pay - 10000000;
                    $one = 0 / 100 * 235000;
                    $two = 10 / 100 * 100000;
                    $three = 20 / 100 * 75000;
                    $four = 30 / 100 * 9590000;
                    $five = 40 / 100 * $taxable;
                    $tax = $one + $two + $three + $four + $five;
                    $paye = round($tax);
                } elseif ($gross_pay >= 410001 && $gross_pay <= 10000000) {
                    $taxable = $gross_pay - 410000;
                    $one = 0 / 100 * 235000;
                    $two = 10 / 100 * 100000;
                    $three = 20 / 100 * 75000;
                    $four = 30 / 100 * $taxable;
                    $tax = $one + $two + $three + $four;
                    $paye = round($tax);
                } elseif ($gross_pay >= 335001 && $gross_pay <= 410000) {
                    $taxable = $gross_pay - 335000;
                    $one = 0 / 100 * 235000;
                    $two = 10 / 100 * 100000;
                    $three = 20 / 100 * $taxable;
                    $tax = $one + $two + $three;
                    $paye = round($tax);
                } elseif ($gross_pay >= 235001 && $gross_pay <= 335000) {
                    $taxable = $gross_pay - 235000;
                    $one = 0 / 100 * 235000;
                    $two = 10 / 100 * $taxable;
                    $tax = $one + $two;
                    $paye = round($tax);
                } elseif ($gross_pay > 1 && $gross_pay <= 235000) {
                    $paye = 0;
                }
            } elseif ($payee_input > 1) {
                // Use pre-calculated amount from frontend
                $paye = $payee_input;
            }

            // Handle NSSF - can be either a flag (0/1) or pre-calculated amount
            $nssf_input = $request->nssf ?? 0;
            $nssf_amount = 0;

            if ($nssf_input == 1) {
                // Calculate NSSF (5% of gross pay)
                $nssf_amount = 5 / 100 * $gross_pay;
            } elseif ($nssf_input > 1) {
                // Use pre-calculated amount from frontend
                $nssf_amount = $nssf_input;
            }

            $payroll = Payroll::create([
                'staff_id' => $staffId,
                'gross_pay' => $gross_pay,
                'payee' => $paye,
                'nssf' => $nssf_amount,
                'business_id' => $user->business_id,
                'branch_id' => $user->branch_id,
                'user_id' => $user->id
            ]);
            $staff = Staff::find($staffId);
            $staff->on_payroll = 1;
            $staff->save();
            $action = 'enrolled staff called ' . $staff->first_name . ' ' . $staff->last_name;
            // $this->functionmaster->log($action,Log::Management);
        });
        return Response(['message'=>'Staff enroll successfully'], 200);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'gross_pay' => 'required',
        ]);
        DB::transaction(function () use ($request, $id) {
            $original_data = Payroll::find($id);
            $payee = $request->payee;
            $nssf = $request->nssf;
            $gross_pay = str_replace(",", "", $request->gross_pay);

            $paye = 0;
            $nssf_amount = 0;

            if ($payee == 1) {
                if ($gross_pay > 10000000) {
                    $taxable = $gross_pay - 10000000;
                    $one = 0 / 100 * 235000;
                    $two = 10 / 100 * 100000;
                    $three = 20 / 100 * 75000;
                    $four = 30 / 100 * 9590000;
                    $five = 40 / 100 * $taxable;

                    $tax = $one + $two + $three + $four + $five;
                    $paye = round($paye + $tax);
                }

                if ($gross_pay >= 410001 && $gross_pay <= 10000000) {
                    $taxable = $gross_pay - 410000;
                    $one = 0 / 100 * 235000;
                    $two = 10 / 100 * 100000;
                    $three = 20 / 100 * 75000;
                    $four = 30 / 100 * $taxable;
                    $tax = $one + $two + $three + $four;
                    $paye = round($paye + $tax);
                }

                if ($gross_pay >= 335001 && $gross_pay <= 410000) {
                    $taxable = $gross_pay - 335000;
                    $one = 0 / 100 * 235000;
                    $two = 10 / 100 * 100000;
                    $three = 20 / 100 * $taxable;
                    $tax = $one + $two + $three;
                    $paye = round($paye + $tax);
                }
                if ($gross_pay >= 235001 && $gross_pay <= 335000) {
                    $taxable = $gross_pay - 235000;
                    $one = 0 / 100 * 235000;
                    $two = 10 / 100 * $taxable;
                    $tax = $one + $two;
                    $paye = round($paye + $tax);
                }

                if ($gross_pay > 1 && $gross_pay <= 235000) {
                    $taxable = 0;
                    $one = 0 / 100 * $taxable;
                    $tax = $one;
                    $paye = round($paye + $tax);
                }
            }
            if ($nssf == 1) {
                $nssf_amount = 5 / 100 * $gross_pay;
            }

            $payroll = Payroll::find($id);
            $payroll->update([
                'gross_pay'=>$gross_pay,
                'payee' => $paye,
                'nssf' => $nssf_amount,
            ]);
            $action = 'updated payroll informtion of employee called '.$payroll->staff->name. 'with details, gross pay from '.$original_data->gross_pay.' to '.$gross_pay.', payee from '.$original_data->payee.' to '.$paye.', nssf from '.$original_data->nssf.' to '.$nssf_amount;
            // $this->functionmaster->log($action,Log::Management);
        });

        return Response(['message'=>'Staff Payroll updated successfully'], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $payroll = Payroll::find($id);
        $staff = Staff::find($payroll->staff_id);
        $staff->update([
            'on_payroll' => 0
        ]);
        $action = "deactivated a Staff called" . $staff->name.' from payroll';
        $payroll->delete();
        // $this->functionmaster->log($action,Log::Management);
        return Response(['message'=>'Staff Payroll deleted successfully'], 200);
    }
}
