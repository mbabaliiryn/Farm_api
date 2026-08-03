<?php

namespace App\Http\Controllers\API\Core;

use App\Http\Controllers\Controller;
use App\Models\Livestock\Livestock;
use App\Models\Livestock\Feed;
use App\Models\Core\Task;
use App\Models\Core\Staff;
use App\Models\Livestock\HealthSchedule;
use App\Models\Core\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Get dashboard summary
     *
     * Returns counts of active livestock, low stock feed, pending tasks, and upcoming health schedules.
     *
     * @group Dashboard
     *
     * @response 200 {
     *   "livestock": {
     *       "total": 25
     *   },
     *   "feed": {
     *       "low_stock": 3
     *   },
     *   "tasks": {
     *       "pending": 5
     *   },
     *   "health": {
     *       "upcoming_schedules": 2
     *   }
     * }
     */
    public function summary(Request $request)
    {
        $user = $request->user();

        $livestockQuery = Livestock::query();
        $feedQuery = Feed::query();
        $taskQuery = Task::query();
        $staffQuery = Staff::query();
        $scheduleQuery = HealthSchedule::query();
        $incomeQuery = Transaction::where('type', 'income');
        $expenseQuery = Transaction::where('type', 'expense');

        if ($user) {
            $businessId = $user->business_id;
            $branchId = $user->branch_id;

            if ($businessId) {
                $livestockQuery->where('business_id', $businessId);
                $feedQuery->where('business_id', $businessId);
                $taskQuery->where('business_id', $businessId);
                $staffQuery->where('business_id', $businessId);
                $scheduleQuery->where('business_id', $businessId);
                $incomeQuery->where('business_id', $businessId);
                $expenseQuery->where('business_id', $businessId);
            }

            if ($branchId && (int) $branchId !== 0) {
                $livestockQuery->where('branch_id', $branchId);
                $feedQuery->where('branch_id', $branchId);
                $taskQuery->where('branch_id', $branchId);
                $staffQuery->where('branch_id', $branchId);
                $scheduleQuery->where('branch_id', $branchId);
                $incomeQuery->where('branch_id', $branchId);
                $expenseQuery->where('branch_id', $branchId);
            }
        }

        $totalLivestock = $livestockQuery->count();
        $activeLivestock = (clone $livestockQuery)
            ->where('status', 'active')
            ->count();
        $lowStockFeed = $feedQuery->whereColumn('quantity', '<=', 'reorder_level')->count();
        $pendingTasks = $taskQuery->whereIn('status', ['pending', 'in-progress'])->count();
        $totalStaff = $staffQuery->count();
        $upcomingSchedules = $scheduleQuery->where('scheduled_date', '>=', Carbon::today())
            ->where('scheduled_date', '<=', Carbon::today()->addDays(7))
            ->where('status', 'pending')
            ->count();

        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $monthEnd = Carbon::now()->endOfMonth()->toDateString();

        $monthlyIncome = (clone $incomeQuery)
            ->whereBetween('date', [$monthStart, $monthEnd])
            ->sum('amount');

        $monthlyExpenses = (clone $expenseQuery)
            ->whereBetween('date', [$monthStart, $monthEnd])
            ->sum('amount');

        $monthlyProfit = $monthlyIncome - $monthlyExpenses;

        return response()->json([
            'total_livestock' => $totalLivestock,
            'active_livestock' => $activeLivestock,
            'total_staff' => $totalStaff,
            'pending_tasks' => $pendingTasks,
            'low_stock_items' => $lowStockFeed,
            'upcoming_health_schedules' => $upcomingSchedules,
            'monthly_income' => (float) $monthlyIncome,
            'monthly_expenses' => (float) $monthlyExpenses,
            'monthly_profit' => (float) $monthlyProfit,
            'recent_activities' => [],
            'livestock_by_species' => [],
            'production_summary' => [],
        ]);
    }
}
