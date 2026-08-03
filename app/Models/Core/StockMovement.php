<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'business_id', 'branch_id', 'inventory_id', 'movement_type',
        'quantity', 'unit_cost', 'reference_type', 'reference_id',
        'batch_number', 'expiry_date', 'from_location', 'to_location',
        'performed_by', 'notes', 'movement_date'
    ];

    protected $casts = [
        'movement_date' => 'date',
        'expiry_date' => 'date',
        'unit_cost' => 'decimal:2',
        'quantity' => 'decimal:2',
    ];

    // Movement types: in, out, transfer, adjustment, expired, damaged
    
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    // Get stock movements audit trail
    public static function getAuditTrail($inventoryId, $startDate = null, $endDate = null)
    {
        $query = self::where('inventory_id', $inventoryId)
            ->with(['performer', 'inventory'])
            ->orderBy('movement_date', 'desc')
            ->orderBy('created_at', 'desc');

        if ($startDate) {
            $query->where('movement_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('movement_date', '<=', $endDate);
        }

        return $query->get()->map(function($movement) {
            return [
                'id' => $movement->id,
                'date' => $movement->movement_date->format('Y-m-d H:i'),
                'type' => $movement->movement_type,
                'quantity' => $movement->quantity,
                'unit_cost' => $movement->unit_cost,
                'total_value' => $movement->quantity * $movement->unit_cost,
                'batch_number' => $movement->batch_number,
                'reference' => $movement->reference_type . ' #' . $movement->reference_id,
                'performed_by' => $movement->performer->name ?? 'System',
                'notes' => $movement->notes
            ];
        });
    }

    // Calculate running balance
    public static function getRunningBalance($inventoryId, $upToDate = null)
    {
        $query = self::where('inventory_id', $inventoryId);

        if ($upToDate) {
            $query->where('movement_date', '<=', $upToDate);
        }

        $movements = $query->orderBy('movement_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        $balance = 0;
        $value = 0;

        foreach ($movements as $movement) {
            if (in_array($movement->movement_type, ['in', 'adjustment'])) {
                $balance += $movement->quantity;
                $value += ($movement->quantity * $movement->unit_cost);
            } else {
                $balance -= $movement->quantity;
                $value -= ($movement->quantity * $movement->unit_cost);
            }
        }

        return [
            'quantity' => $balance,
            'total_value' => $value,
            'average_cost' => $balance > 0 ? $value / $balance : 0
        ];
    }

    // Get stock movements summary by type
    public static function getMovementsSummary($businessId, $branchId = null, $startDate = null, $endDate = null)
    {
        $query = self::where('business_id', $businessId);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($startDate) {
            $query->where('movement_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('movement_date', '<=', $endDate);
        }

        $movements = $query->get();

        $summary = [
            'total_movements' => $movements->count(),
            'by_type' => []
        ];

        foreach ($movements as $movement) {
            $type = $movement->movement_type;
            
            if (!isset($summary['by_type'][$type])) {
                $summary['by_type'][$type] = [
                    'count' => 0,
                    'total_quantity' => 0,
                    'total_value' => 0
                ];
            }

            $summary['by_type'][$type]['count']++;
            $summary['by_type'][$type]['total_quantity'] += $movement->quantity;
            $summary['by_type'][$type]['total_value'] += ($movement->quantity * $movement->unit_cost);
        }

        return $summary;
    }
}
