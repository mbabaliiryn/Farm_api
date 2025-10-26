<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\FunctionController;
use App\Http\Controllers\Controller;
use App\Http\Resources\StaffPayrollResource;
// use App\Models\Log;
use App\Models\Payroll;
use App\Models\Staff;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
        $request->validate([
            'staff' => 'required',
            'gross_pay' => 'required',
        ]);

        $user = Auth::user();
        DB::transaction(function () use ($request, $user) {
            $payee = $request->payee;
            $nssf = $request->nssf;
            $gross_pay = str_replace(",", "", $request->gross_pay);

            $paye = 0;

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
                $nssf = 5 / 100 * $gross_pay;
            }

            $payroll = Payroll::create([
                'staff_id' => $request->staff_id,
                'gross_pay' => $gross_pay,
                'payee' => $paye,
                'nssf' => $nssf,
                'business_id' => $user->business_id,
                'branch_id' => $user->branch_id,
                'user_id' => $user->id
            ]);
            $staff = Staff::find($request->staff_id);
            $staff->on_payroll = 1;
            $staff->save();
            $action = 'enrolled staff called ' . Staff::find($request->staff_id)->name;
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
            $nssf = $request->payee;
            $gross_pay = str_replace(",", "", $request->gross_pay);

            $paye = 0;
            $nssf = 0;

            if ($payee == 'Yes') {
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
            if ($nssf == 'Yes') {
                $nssf = 5 / 100 * $gross_pay;
            }

            $payroll = Payroll::find($id);
            $payroll->update([
                'gross_pay'=>$gross_pay,
                'payee' => $paye,
                'nssf' => $nssf,
            ]);
            $action = 'updated payroll informtion of employee called '.$payroll->staff->name. 'with details, gross pay from '.$original_data->gross_pay.' to '.$gross_pay.', payee from '.$original_data->payee.' to '.$paye.', nssf from '.$original_data->nssf.' to '.$nssf;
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
