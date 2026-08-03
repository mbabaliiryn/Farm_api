<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\SalaryResource;
use App\Models\Core\SalaryAdvancePayment;
// use App\Models\Log;
// use App\Models\PaymentOption;
use App\Models\Core\Payroll;
use App\Models\Core\SalaryPayment;
use App\Models\Core\Staff;
use App\Models\Core\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalaryController extends Controller
{
    public $functionmaster;

    // public function __construct(){
    //     $this->functionmaster  = new FunctionController();
    // }

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = SalaryPayment::query();
       
        if ($user->branch_id == 0) {
            $query->where('business_id', $user->business_id);
        } else {
            $query->where('branch_id', $user->branch_id);
        }

        $query->where('status', 1)->orderByDesc('created_at');

        $perPage = $request->input('per_page', 5);
        $salaries = $query->paginate($perPage);
        $meta = $salaries->toArray();

        return response()->json([
            'data'  => SalaryResource::collection($salaries),
            'links' => $salaries->linkCollection()->toArray(),
            'meta'  => [
                'current_page' => $meta['current_page'],
                'from'         => $meta['from'],
                'last_page'    => $meta['last_page'],
                'links'        => $meta['links'],
                'path'         => $meta['path'],
                'per_page'     => $meta['per_page'],
                'to'           => $meta['to'],
                'total'        => $meta['total'],
            ]
        ]);
    }

    public function monthly_staff_salaries()
    {
        $user = Auth::user();
        $currentMonth = Carbon::now()->format('Y-m');
        $salaries = DB::table('payrolls')
            ->join('staff', 'staff.id', '=', 'payrolls.staff_id')
            ->select(
                'staff.name as staff_name',
                'staff.id as staff_id',
                DB::raw('FORMAT(payrolls.gross_pay - (payrolls.payee + payrolls.nssf), 0) as net_pay'),
                DB::raw('(SELECT FORMAT(IFNULL(SUM(s.amount_paid), 0), 0)
                        FROM salaries s
                        WHERE s.staff_id = payrolls.staff_id
                            AND DATE_FORMAT(s.month_year, "%Y-%m") = "' . $currentMonth . '") as total_paid'),
                DB::raw('(SELECT FORMAT(IFNULL(SUM(sa.amount), 0), 0)
                        FROM salary_advances sa
                        WHERE sa.staff_id = payrolls.staff_id
                            AND DATE_FORMAT(sa.month_year, "%Y-%m") = "' . $currentMonth . '") as total_advances'),
                DB::raw('FORMAT((payrolls.gross_pay - (payrolls.payee + payrolls.nssf)) -
                        ((SELECT IFNULL(SUM(s.amount_paid), 0)
                        FROM salaries s
                        WHERE s.staff_id = payrolls.staff_id
                            AND DATE_FORMAT(s.month_year, "%Y-%m") = "' . $currentMonth . '") +
                        (SELECT IFNULL(SUM(sa.amount), 0)
                            FROM salary_advances sa
                            WHERE sa.staff_id = payrolls.staff_id
                            AND DATE_FORMAT(sa.month_year, "%Y-%m") = "' . $currentMonth . '")), 0) as balance'),
                DB::raw('"' . $currentMonth . '" as month_year')
            )
            ->where('staff.branch_id', $user->branch_id)
            ->get();
        return $salaries;
    }

    public function calculateSalary(Request $request)
    {
        $staff = Staff::find($request->staffId);
        $month = $request->selected_month;
        $firstDayOfMonth = Carbon::createFromFormat('Y-m', $month)->startOfMonth();

        $payrollDetails = Payroll::where('staff_id', $request->staffId)->first();
        $advance = SalaryAdvancePayment::where(['staff_id' => $request->staffId, 'month_year' => $firstDayOfMonth,'status'=>'Active'])->sum('amount');

        $advance_amount = $advance ?: 0;
        $salary_info = SalaryPayment::where(['staff_id' => $request->staffId, 'month_year' => $firstDayOfMonth])->first();

        if ($salary_info) {
            $total_amount = $payrollDetails->gross_pay - ($payrollDetails->payee + $payrollDetails->nssf + $advance_amount + $salary_info->amount_paid);
        } else {
            $total_amount = $payrollDetails->gross_pay - ($payrollDetails->payee + $payrollDetails->nssf + $advance_amount);
        }
        return response()->json(['total_amount' => $total_amount]);
    }

    public function create()
    {
        $user = Auth::user();
        // $modes = PaymentOption::where(['branch_id' => $user->branch_id, 'status' => 'Active'])->get();
        $staffs = Staff::select('id', 'name')->where(['branch_id' => $user->branch_id, 'status' => 'Active', 'on_payroll' => 1])->get();
        return view('human_resource.salary_multiple_payment', compact('modes', 'staffs'));
    }

    public function store(Request $request)
    {
        if($request->type == 1){
            $request->validate([
                'staff' => 'required',
                'month_year' => 'required',
                'mode' => 'required',
                'date' => 'required',
            ]);

            DB::transaction(function () use ($request) {
                foreach($request->staff as $staff){
                    $user = Auth::user();
                    $month_year = Carbon::createFromFormat('Y-m', $request->month_year)->startOfMonth();
                    $payrollDetails = Payroll::where('staff_id', $staff['id'])->first();
                    $advances = SalaryAdvancePayment::where('staff_id', $staff['id'])->where('month_year', $month_year)->sum('amount');
                    $payments = SalaryPayment::where('staff_id', $staff['id'])->where('month_year', $month_year)->sum('amount_paid');
                    $netPay = $payrollDetails->gross_pay - ($payrollDetails->payee + $payrollDetails->nssf + $advances + $payments);

                    $salary = SalaryPayment::create([
                        'staff_id' => $staff['id'],
                        'month_year' => $month_year,
                        'amount_paid' => $netPay,
                        'payment_mode' => $request->mode,
                        'date' => $request->date,
                        'business_id' => $user->business_id,
                        'branch_id' => $user->branch_id,
                        'user_id' => $user->id
                    ]);

                    // Log payment
                    $action = 'Paid salary of ' . number_format($salary->amount_paid) . ' for staff ' . $staff['name'];
                    // $this->functionmaster->log($action, Log::Management);

                    // Record in Transactions
                    $this->functionmaster->transaction(19, $salary->id, 0, $salary->amount_paid, $salary->payment_mode, "Recorded a salary payment");
                }
            });
        } else {
            $request->validate([
                'staff' => 'required',
                'month_year' => 'required',
                'amount_paid' => 'required',
                'mode' => 'required',
                'date' => 'required',
            ]);

            DB::transaction(function () use ($request) {
                $user = Auth::user();
                $month_year = Carbon::createFromFormat('Y-m', $request->month_year)->startOfMonth();

                $salary = SalaryPayment::create([
                    'staff_id' => $request->staff,
                    'month_year' => $month_year,
                    'amount_paid' => str_replace(',','',$request->amount_paid),
                    'payment_mode' => $request->mode,
                    'date' => $request->date,
                    'business_id' => $user->business_id,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id
                ]);

                // Log payment
                $action = 'Paid salary of ' . $request->amount_paid . ' for staff ' . Staff::find($request->staff)->name;
                // $this->functionmaster->log($action, Log::Management);

                // Record in Transactions
                $this->functionmaster->transaction(19, $salary->id, 0, $salary->amount_paid, $salary->payment_mode, "Recorded a salary payment");
            });
        }

        return response(['message' => 'Staff salary payment recorded successfully'], 200);
    }

    public function paySalaries(Request $request)
    {
        $request->validate([
            'staffs' => 'required',
            'month_year' => 'required',
            'mode' => 'required',
            'date' => 'required',
        ]);

        DB::transaction(function () use ($request) {
            $staffs = $request->staffs;
            $user = Auth::user();
            $month_year = Carbon::createFromFormat('Y-m', $request->month_year)->startOfMonth();

            foreach ($staffs as $staff) {
                $payrollDetails = Payroll::where('staff_id', $staff)->first();
                $advances = SalaryAdvancePayment::where('staff_id', $staff)->where('month_year', $month_year)->sum('amount');
                $salary = SalaryPayment::where(['staff_id' => $staff, 'month_year' => $month_year])->first();

                if($salary){
                    $netPay = $payrollDetails->gross_pay - ($payrollDetails->payee + $payrollDetails->nssf + $advances + $salary->amount_paid);
                    $salary->amount_paid += $netPay;
                    $salary->save();

                    $action = 'Paid salary of ' . $netPay . ' for staff ' . Staff::find($staff)->name;
                    // $this->functionmaster->log($action, Log::Management);

                    $this->functionmaster->transaction(19, $salary->id, 0, $netPay, $salary->payment_mode, "Recorded a salary payment");
                } else {
                    $netPay = $payrollDetails->gross_pay - ($payrollDetails->payee + $payrollDetails->nssf + $advances);
                    $salary = SalaryPayment::create([
                        'staff_id' => $staff,
                        'month_year' => $month_year,
                        'amount_paid' => $netPay,
                        'payment_mode' => $request->mode,
                        'date' => $request->date,
                        'business_id' => $user->business_id,
                        'branch_id' => $user->branch_id,
                        'user_id' => $user->id
                    ]);

                    $action = 'Paid salary of ' . $netPay . ' for staff ' . Staff::find($staff)->name;
                    // $this->functionmaster->log($action, Log::Management);

                    $this->functionmaster->transaction(19, $salary->id, 0, $salary->amount_paid, $salary->payment_mode, "Recorded a salary payment");
                }
            }
        });

        return response(['message'=>'Staff salary payments recorded successfully'], 200);
    }

    public function update(Request $request, string $id)
    {
        $request->validate(['amount_paid' => 'required']);

        DB::transaction(function () use ($request,$id) {
            $salary = SalaryPayment::find($id);
            $salary->update(['amount_paid' => str_replace(',','',$request->amount_paid)]);

            Transaction::where(['category'=>19, 'tId'=>$id])->update([
                'amount_out' => str_replace(',','',$request->amount_paid),
            ]);

            $action = "Updated salary payment to ".$salary->amount_paid." for staff ". Staff::find($salary->staff_id)->name;
            // $this->functionmaster->log($action,Log::Management);
        });

        return response(['message'=>'Staff salary updated successfully'], 200);
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $salary = SalaryPayment::find($id);
            $staff = Staff::find($salary->staff_id);

            Transaction::where('category',19)->where('tId',$id)->where('branch_id',Auth::user()->branch_id)->delete();

            $action = "Deleted salary payment of ".$salary->amount_paid." for staff ".$staff->name;
            $salary->delete();
            // $this->functionmaster->log($action,Log::Management);
        });

        return response(['message'=>'Staff salary payment deleted successfully'], 200);
    }
};