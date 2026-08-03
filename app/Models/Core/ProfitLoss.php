<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class ProfitLoss extends Model
{
    protected $table = 'profit_loss';

    protected $fillable = [
        'business_id', 'branch_id', 'period_start', 'period_end',
        'total_income', 'total_expenses', 'gross_profit', 'net_profit',
        'details', 'generated_by'
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'total_income' => 'decimal:2',
        'total_expenses' => 'decimal:2',
        'gross_profit' => 'decimal:2',
        'net_profit' => 'decimal:2',
        'details' => 'array',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    /**
     * Generate comprehensive Profit & Loss statement
     */
    public static function generateStatement($businessId, $branchId = null, $startDate, $endDate)
    {
        // INCOME
        $incomeSummary = Income::getIncomeSummary($businessId, $branchId, $startDate, $endDate);
        
        // EXPENSES
        $expenseSummary = Expense::getExpenseSummary($businessId, $branchId, $startDate, $endDate);
        
        // PAYROLL
        $payrollQuery = Payroll::whereBetween('period_start', [$startDate, $endDate]);
        $payrollCost = $payrollQuery->sum('net_salary');
        
        // DEPRECIATION
        $depreciationQuery = AssetDepreciation::whereBetween('period_start', [$startDate, $endDate]);
        $depreciationCost = $depreciationQuery->sum('depreciation_amount');
        
        // INVENTORY VALUATION (Cost of Goods Sold)
        $inventoryQuery = Inventory::where('business_id', $businessId);
        if ($branchId) {
            $inventoryQuery->where('branch_id', $branchId);
        }
        
        $totalInventoryValue = 0;
        foreach ($inventoryQuery->get() as $inventory) {
            $value = $inventory->getInventoryValue();
            $totalInventoryValue += $value['total_value'];
        }

        // CALCULATIONS
        $totalIncome = $incomeSummary['total_income'];
        $totalExpenses = $expenseSummary['total_expenses'] + $payrollCost + $depreciationCost;
        $grossProfit = $totalIncome - $expenseSummary['total_expenses'];
        $netProfit = $totalIncome - $totalExpenses;

        return [
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            
            // INCOME SECTION
            'income' => [
                'total' => round($totalIncome, 2),
                'by_category' => $incomeSummary['by_category'],
                'by_month' => $incomeSummary['by_month']
            ],
            
            // EXPENSES SECTION
            'expenses' => [
                'operating_expenses' => round($expenseSummary['total_expenses'], 2),
                'payroll' => round($payrollCost, 2),
                'depreciation' => round($depreciationCost, 2),
                'total' => round($totalExpenses, 2),
                'by_category' => $expenseSummary['by_category']
            ],
            
            // PROFITABILITY
            'profitability' => [
                'gross_profit' => round($grossProfit, 2),
                'net_profit' => round($netProfit, 2),
                'gross_profit_margin' => $totalIncome > 0 ? round(($grossProfit / $totalIncome) * 100, 2) : 0,
                'net_profit_margin' => $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 2) : 0
            ],
            
            // INVENTORY
            'inventory_valuation' => round($totalInventoryValue, 2)
        ];
    }

    /**
     * Calculate KPIs for dashboard
     */
    public static function calculateKPIs($businessId, $branchId = null, $startDate = null, $endDate = null)
    {
        $statement = self::generateStatement($businessId, $branchId, $startDate ?? now()->subMonth(), $endDate ?? now());

        // Get livestock metrics
        $livestockQuery = Livestock::where('business_id', $businessId);
        if ($branchId) {
            $livestockQuery->where('branch_id', $branchId);
        }
        
        $totalAnimals = $livestockQuery->where('status', 'active')->count();
        $totalCost = $statement['expenses']['total'];
        
        // Cost per animal
        $costPerAnimal = $totalAnimals > 0 ? $totalCost / $totalAnimals : 0;

        // Get feed allocation costs
        $feedCost = Expense::where('business_id', $businessId)
            ->where('category', 'feed')
            ->whereBetween('date', [$startDate ?? now()->subMonth(), $endDate ?? now()])
            ->sum('amount');

        // ROI calculation (if there were investments)
        $roi = $statement['income']['total'] > 0 
            ? (($statement['profitability']['net_profit'] / $statement['income']['total']) * 100)
            : 0;

        return [
            'total_revenue' => $statement['income']['total'],
            'total_expenses' => $statement['expenses']['total'],
            'net_profit' => $statement['profitability']['net_profit'],
            'profit_margin' => $statement['profitability']['net_profit_margin'],
            'cost_per_animal' => round($costPerAnimal, 2),
            'total_animals' => $totalAnimals,
            'feed_cost' => round($feedCost, 2),
            'roi_percentage' => round($roi, 2),
            'inventory_value' => $statement['inventory_valuation']
        ];
    }
}
