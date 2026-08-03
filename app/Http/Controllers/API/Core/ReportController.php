<?php

namespace App\Http\Controllers\API\Core;

use App\Http\Controllers\Controller;
use App\Models\Core\Transaction;
use App\Models\Livestock\Livestock;
use App\Models\Livestock\AnimalRecord;
use App\Models\Livestock\Treatment;
use App\Models\Livestock\HealthSchedule;
use App\Models\Livestock\FeedConsumption;
use App\Models\Core\Inventory;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    /**
     * Generate a report
     *
     * Generates various reports such as financial summary, livestock performance, health report,
     * feed consumption, and inventory status.
     *
     * @group Reports
     * @urlParam reportName string required The report type. Must be one of: financial-summary, livestock-performance, health-report, feed-consumption, inventory-status. Example: financial-summary
     * @queryParam start_date date Optional start date for the report. Defaults to 1 month ago. Example: 2025-09-06
     * @queryParam end_date date Optional end date for the report. Defaults to today. Example: 2025-10-06
     *
     * @response 200 {
     *   "report_name": "financial-summary",
     *   "period": {
     *     "start_date": "2025-09-06",
     *     "end_date": "2025-10-06"
     *   },
     *   "data": {
     *     "income": 5000,
     *     "expenses": 2000,
     *     "net_profit": 3000,
     *     "transactions": [
     *       {"id":1,"type":"income","category":"sales","amount":1000,"date":"2025-10-01"}
     *     ]
     *   }
     * }
     *
     * @response 400 {
     *   "error": "Invalid report name"
     * }
     */
    public function generate($reportName, Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->subMonth());
        $endDate = $request->get('end_date', Carbon::now());

        $reportData = [];

        switch ($reportName) {
            case 'financial-summary':
                $transactions = Transaction::whereBetween('date', [$startDate, $endDate])->get();
                $income = $transactions->where('type', 'income')->sum('amount');
                $expenses = $transactions->where('type', 'expense')->sum('amount');

                $reportData = [
                    'income' => $income,
                    'expenses' => $expenses,
                    'net_profit' => $income - $expenses,
                    'transactions' => $transactions
                ];
                break;

            case 'livestock-performance':
                $animals = Livestock::where('status', 'active')->get();
                $weightRecords = AnimalRecord::with('animal')
                    ->where('type', 'weight')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->get();

                $avgWeight = $weightRecords->avg(fn($record) => $record->details['weight'] ?? 0);

                $reportData = [
                    'total_animals' => $animals->count(),
                    'weight_records' => $weightRecords,
                    'average_weight' => round($avgWeight, 2)
                ];
                break;

            case 'health-report':
                $treatments = Treatment::with('animal')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->get();
                $schedules = HealthSchedule::whereBetween('scheduled_date', [$startDate, $endDate])->get();

                $reportData = [
                    'total_treatments' => $treatments->count(),
                    'schedules' => $schedules,
                    'treatments' => $treatments
                ];
                break;

            case 'feed-consumption':
                $consumption = FeedConsumption::with('feed')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->get();
                $totalConsumption = $consumption->sum('quantity');

                $reportData = [
                    'total_consumption' => $totalConsumption,
                    'consumption' => $consumption
                ];
                break;

            case 'inventory-status':
                $inventory = Inventory::all();
                $lowStock = $inventory->filter(fn($item) => $item->quantity <= $item->reorder_level);
                $expired = $inventory->filter(fn($item) => $item->expiry_date && $item->expiry_date < Carbon::now());

                $reportData = [
                    'total_items' => $inventory->count(),
                    'low_stock' => $lowStock->values(),
                    'expired' => $expired->values(),
                    'inventory' => $inventory
                ];
                break;

            default:
                return response()->json(['error' => 'Invalid report name'], 400);
        }

        return response()->json([
            'report_name' => $reportName,
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'data' => $reportData
        ]);
    }
}
