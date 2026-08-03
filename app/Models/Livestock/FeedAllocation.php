<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class FeedAllocation extends Model
{
    protected $fillable = [
        'user_id', 'branch_id', 'business_id',
        'animal_id', 'feed_id', 'quantity', 'date', 'notes'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function feed()
    {
        return $this->belongsTo(FeedInventory::class, 'feed_id');
    }

    public function animal()
    {
        return $this->belongsTo(Livestock::class, 'animal_id');
    }

    // Get feed consumption summary for a business/branch
    public static function getConsumptionSummary($businessId, $branchId = null, $startDate = null, $endDate = null)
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

        $allocations = $query->with(['feed', 'animal'])->get();
        
        $summary = [
            'total_allocations' => $allocations->count(),
            'total_quantity' => $allocations->sum('quantity'),
            'total_cost' => 0,
            'animals_fed' => $allocations->pluck('animal_id')->unique()->count(),
            'by_feed_type' => [],
            'by_animal' => []
        ];

        foreach ($allocations as $allocation) {
            if ($allocation->feed) {
                $feedType = $allocation->feed->feed_type;
                $costPerUnit = $allocation->feed->cost_per_unit ?? 0;
                $cost = $allocation->quantity * $costPerUnit;
                
                $summary['total_cost'] += $cost;
                
                // By feed type
                if (!isset($summary['by_feed_type'][$feedType])) {
                    $summary['by_feed_type'][$feedType] = [
                        'quantity' => 0,
                        'cost' => 0,
                        'allocations' => 0
                    ];
                }
                
                $summary['by_feed_type'][$feedType]['quantity'] += $allocation->quantity;
                $summary['by_feed_type'][$feedType]['cost'] += $cost;
                $summary['by_feed_type'][$feedType]['allocations']++;
                
                // By animal
                $animalId = $allocation->animal_id;
                if (!isset($summary['by_animal'][$animalId])) {
                    $summary['by_animal'][$animalId] = [
                        'animal_code' => $allocation->animal->animal_code ?? 'N/A',
                        'quantity' => 0,
                        'cost' => 0
                    ];
                }
                
                $summary['by_animal'][$animalId]['quantity'] += $allocation->quantity;
                $summary['by_animal'][$animalId]['cost'] += $cost;
            }
        }

        return $summary;
    }
}