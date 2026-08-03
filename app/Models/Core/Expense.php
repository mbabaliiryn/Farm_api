<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'business_id', 'branch_id', 'enterprise_type', 'date', 'category', 'amount', 
        'vendor', 'description', 'payment_method', 'reference_number',
        'related_entity_type', 'related_entity_id', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
    ];

    // Categories: feed, veterinary, labor, utilities, maintenance, transport, other

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    // Get expense summary by category
    public static function getExpenseSummary($businessId, $branchId = null, $startDate = null, $endDate = null)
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

        $expenses = $query->get();

        $summary = [
            'total_expenses' => $expenses->sum('amount'),
            'by_category' => [],
            'by_month' => []
        ];

        foreach ($expenses as $item) {
            $category = $item->category;
            $month = $item->date->format('Y-m');

            if (!isset($summary['by_category'][$category])) {
                $summary['by_category'][$category] = 0;
            }
            $summary['by_category'][$category] += $item->amount;

            if (!isset($summary['by_month'][$month])) {
                $summary['by_month'][$month] = 0;
            }
            $summary['by_month'][$month] += $item->amount;
        }

        return $summary;
    }
}
