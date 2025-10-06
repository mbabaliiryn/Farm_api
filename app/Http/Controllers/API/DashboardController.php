<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Livestock;
use App\Models\Feed;
use App\Models\Task;
use App\Models\HealthSchedule;
use Carbon\Carbon;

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
    public function summary()
    {
        $livestockCount = Livestock::where('status', 'active')->count();
        $lowStockFeed = Feed::whereColumn('quantity', '<=', 'reorder_level')->count();
        $pendingTasks = Task::whereIn('status', ['pending', 'in-progress'])->count();
        $upcomingSchedules = HealthSchedule::where('scheduled_date', '>=', Carbon::today())
            ->where('scheduled_date', '<=', Carbon::today()->addDays(7))
            ->where('status', 'pending')
            ->count();

        return response()->json([
            'livestock' => ['total' => $livestockCount],
            'feed' => ['low_stock' => $lowStockFeed],
            'tasks' => ['pending' => $pendingTasks],
            'health' => ['upcoming_schedules' => $upcomingSchedules]
        ]);
    }
}
