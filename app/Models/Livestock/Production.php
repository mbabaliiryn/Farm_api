<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class Production extends Model
{
    protected $table = 'production';

    protected $fillable = [
        'user_id', 'business_id', 'branch_id', 'animal_id', 'production_type',
        'date', 'quantity', 'unit', 'quality_grade', 'sold_quantity',
        'price_per_unit', 'revenue', 'notes', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
        'quantity' => 'decimal:2',
        'sold_quantity' => 'decimal:2',
        'price_per_unit' => 'decimal:2',
        'revenue' => 'decimal:2',
    ];

    // Production types: milk, eggs, wool, honey, etc.

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function animal()
    {
        return $this->belongsTo(Livestock::class, 'animal_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Module Interaction: Record production and update metrics
     */
    public static function recordProduction($data, $userId = null)
    {
        // Create production record
        $production = self::create(array_merge($data, [
            'recorded_by' => $userId
        ]));

        // If sold, create income entry
        if (isset($data['sold_quantity']) && $data['sold_quantity'] > 0 && isset($data['price_per_unit'])) {
            $revenue = $data['sold_quantity'] * $data['price_per_unit'];
            $production->update(['revenue' => $revenue]);

            Income::create([
                'business_id' => $data['business_id'],
                'branch_id' => $data['branch_id'],
                'date' => $data['date'],
                'category' => $data['production_type'] . '_sale',
                'amount' => $revenue,
                'source' => 'Production Sale',
                'description' => ucfirst($data['production_type']) . " production sale - {$data['sold_quantity']} {$data['unit']}",
                'related_entity_type' => 'production',
                'related_entity_id' => $production->id,
                'recorded_by' => $userId
            ]);
        }

        // Update animal performance score
        if (isset($data['animal_id'])) {
            $animal = Livestock::find($data['animal_id']);
            if ($animal) {
                $performanceScore = self::calculateAnimalPerformanceScore($animal->id);
                return [
                    'production' => $production,
                    'performance_score' => $performanceScore,
                    'revenue_created' => isset($revenue) ? $revenue : 0
                ];
            }
        }

        return [
            'production' => $production,
            'revenue_created' => isset($revenue) ? $revenue : 0
        ];
    }

    /**
     * Calculate cost per litre/unit
     */
    public static function calculateCostPerUnit($businessId, $branchId = null, $productionType = 'milk', $startDate = null, $endDate = null)
    {
        $query = self::where('business_id', $businessId)
            ->where('production_type', $productionType);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }

        $totalProduction = $query->sum('quantity');

        // Get total costs for the period
        $expensesQuery = Expense::where('business_id', $businessId);
        
        if ($branchId) {
            $expensesQuery->where('branch_id', $branchId);
        }

        if ($startDate) {
            $expensesQuery->where('date', '>=', $startDate);
        }

        if ($endDate) {
            $expensesQuery->where('date', '<=', $endDate);
        }

        $totalCost = $expensesQuery->sum('amount');

        $costPerUnit = $totalProduction > 0 ? $totalCost / $totalProduction : 0;

        return [
            'production_type' => $productionType,
            'total_production' => round($totalProduction, 2),
            'total_cost' => round($totalCost, 2),
            'cost_per_unit' => round($costPerUnit, 2),
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ]
        ];
    }

    /**
     * Calculate animal performance score based on production
     */
    public static function calculateAnimalPerformanceScore($animalId, $days = 30)
    {
        $productions = self::where('animal_id', $animalId)
            ->where('date', '>=', now()->subDays($days))
            ->get();

        if ($productions->isEmpty()) {
            return [
                'score' => 0,
                'total_production' => 0,
                'average_daily' => 0,
                'trend' => 'no_data'
            ];
        }

        $totalProduction = $productions->sum('quantity');
        $averageDaily = $totalProduction / $days;

        // Calculate trend (comparing first half vs second half)
        $midpoint = now()->subDays($days / 2);
        $firstHalf = $productions->where('date', '<', $midpoint)->sum('quantity');
        $secondHalf = $productions->where('date', '>=', $midpoint)->sum('quantity');

        $trend = 'stable';
        if ($secondHalf > $firstHalf * 1.1) {
            $trend = 'increasing';
        } elseif ($secondHalf < $firstHalf * 0.9) {
            $trend = 'decreasing';
        }

        // Score based on consistency and volume
        $score = min(100, ($averageDaily * 10) + ($productions->count() / $days * 100));

        return [
            'score' => round($score, 2),
            'total_production' => round($totalProduction, 2),
            'average_daily' => round($averageDaily, 2),
            'days_counted' => $productions->count(),
            'trend' => $trend
        ];
    }

    /**
     * Get production dashboard data
     */
    public static function getDashboardData($businessId, $branchId = null, $startDate = null, $endDate = null)
    {
        $query = self::where('business_id', $businessId);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }

        $productions = $query->get();

        $dashboard = [
            'total_production' => $productions->sum('quantity'),
            'total_sold' => $productions->sum('sold_quantity'),
            'total_revenue' => $productions->sum('revenue'),
            'by_type' => [],
            'by_month' => [],
            'top_producers' => []
        ];

        // By production type
        foreach ($productions->groupBy('production_type') as $type => $items) {
            $dashboard['by_type'][$type] = [
                'quantity' => $items->sum('quantity'),
                'sold' => $items->sum('sold_quantity'),
                'revenue' => $items->sum('revenue')
            ];
        }

        // By month
        foreach ($productions->groupBy(function($item) {
            return $item->date->format('Y-m');
        }) as $month => $items) {
            $dashboard['by_month'][$month] = [
                'quantity' => $items->sum('quantity'),
                'revenue' => $items->sum('revenue')
            ];
        }

        // Top producers (by animal)
        $animalProduction = $productions->groupBy('animal_id')->map(function($items) {
            return [
                'animal_id' => $items->first()->animal_id,
                'animal_code' => $items->first()->animal->animal_code ?? 'N/A',
                'total_quantity' => $items->sum('quantity'),
                'total_revenue' => $items->sum('revenue')
            ];
        })->sortByDesc('total_quantity')->take(10)->values();

        $dashboard['top_producers'] = $animalProduction;

        return $dashboard;
    }
}
