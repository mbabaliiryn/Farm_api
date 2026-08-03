<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Income extends Model
{
    protected $table = 'income';

    protected $fillable = [
        'business_id', 'branch_id', 'enterprise_type', 'date', 'category', 'amount', 
        'source', 'description', 'payment_method', 'reference_number',
        'related_entity_type', 'related_entity_id', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
    ];

    // Categories: livestock_sale, milk_sale, product_sale, service, other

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

    // Get income summary by category
    public static function getIncomeSummary($businessId, $branchId = null, $startDate = null, $endDate = null)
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

        $income = $query->get();

        $summary = [
            'total_income' => $income->sum('amount'),
            'by_category' => [],
            'by_month' => []
        ];

        foreach ($income as $item) {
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
