<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;


class InventoryController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $user = Auth::user();
        $items = Inventory::where('branch_id', $user->branch_id)
            ->where('business_id', $user->business_id)
            ->get();
        return response()->json($items);
    }

    public function store(Request $request)
    {
        $request->validate([
            'item_name'=>'required|string',
            'category'=>'nullable|string',
            'quantity'=>'required|numeric',
            'unit'=>'required|string',
            'min_stock_alert'=>'nullable|numeric',
            'supplier_id'=>'required|exists:suppliers,id',
            'expiry_date'=>'nullable|date'
        ]);

        $user = Auth::user();
        $item = Inventory::create([
            'user_id'=>$user->id,
            'branch_id'=>$user->branch_id,
            'business_id'=>$user->business_id,
            'item_name'=>$request->item_name,
            'category'=>$request->category,
            'quantity'=>$request->quantity,
            'unit'=>$request->unit,
            'min_stock_alert'=>$request->min_stock_alert,
            'supplier_id'=>$request->supplier_id,
            'expiry_date'=>$request->expiry_date
        ]);

        return response()->json($item, 201);
    }

    public function show($id)
    {
        $user = Auth::user();
        $item = Inventory::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        return response()->json($item);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $item = Inventory::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $item->update($request->only([
            'item_name','category','quantity','unit','min_stock_alert','supplier_id','expiry_date'
        ]));

        return response()->json($item);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $item = Inventory::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        $item->delete();
        return response()->json(['message'=>'Inventory item deleted']);
    }

    // FIFO/LIFO VALUATION

    public function calculateFIFOValue($id)
    {
        $user = Auth::user();
        $inventory = Inventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $movements = $inventory->stockMovements()
            ->where('movement_type', 'in')
            ->whereRaw('quantity > (SELECT COALESCE(SUM(quantity), 0) FROM stock_movements WHERE movement_type = "out" AND inventory_id = ? AND created_at < stock_movements.created_at)', [$inventory->id])
            ->orderBy('movement_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        $remainingQty = $inventory->quantity;
        $totalValue = 0;

        foreach ($movements as $movement) {
            if ($remainingQty <= 0) break;

            $qtyToUse = min($remainingQty, $movement->quantity);
            $totalValue += ($qtyToUse * $movement->unit_cost);
            $remainingQty -= $qtyToUse;
        }

        return response()->json([
            'method' => 'FIFO',
            'total_value' => round($totalValue, 2),
            'quantity' => $inventory->quantity,
            'average_cost' => $inventory->quantity > 0 ? round($totalValue / $inventory->quantity, 2) : 0
        ]);
    }

    public function calculateLIFOValue($id)
    {
        $user = Auth::user();
        $inventory = Inventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $movements = $inventory->stockMovements()
            ->where('movement_type', 'in')
            ->orderBy('movement_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $remainingQty = $inventory->quantity;
        $totalValue = 0;

        foreach ($movements as $movement) {
            if ($remainingQty <= 0) break;

            $qtyToUse = min($remainingQty, $movement->quantity);
            $totalValue += ($qtyToUse * $movement->unit_cost);
            $remainingQty -= $qtyToUse;
        }

        return response()->json([
            'method' => 'LIFO',
            'total_value' => round($totalValue, 2),
            'quantity' => $inventory->quantity,
            'average_cost' => $inventory->quantity > 0 ? round($totalValue / $inventory->quantity, 2) : 0
        ]);
    }

    public function getInventoryValue($id)
    {
        $user = Auth::user();
        $inventory = Inventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $method = $inventory->valuation_method ?? 'FIFO';
        
        if ($method === 'LIFO') {
            return $this->calculateLIFOValue($id);
        } else {
            return $this->calculateFIFOValue($id);
        }
    }

    // EXPIRY TRACKING

    public function getExpiringItems($id, Request $request)
    {
        $user = Auth::user();
        $inventory = Inventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $days = $request->get('days', 30);
        
        $items = $inventory->purchaseItems()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>', now())
            ->where('expiry_date', '<=', now()->addDays($days))
            ->orderBy('expiry_date', 'asc')
            ->get();

        return response()->json($items);
    }

    public function getExpiredItems($id)
    {
        $user = Auth::user();
        $inventory = Inventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $items = $inventory->purchaseItems()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', now())
            ->orderBy('expiry_date', 'desc')
            ->get();

        return response()->json($items);
    }

    public function getExpirySummary($id)
    {
        $user = Auth::user();
        $inventory = Inventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $expiringSoon = $inventory->purchaseItems()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>', now())
            ->where('expiry_date', '<=', now()->addDays(30))
            ->orderBy('expiry_date', 'asc')
            ->get();

        $expired = $inventory->purchaseItems()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', now())
            ->orderBy('expiry_date', 'desc')
            ->get();

        return response()->json([
            'expiring_soon_count' => $expiringSoon->count(),
            'expiring_soon_quantity' => $expiringSoon->sum('quantity'),
            'expired_count' => $expired->count(),
            'expired_quantity' => $expired->sum('quantity'),
            'expiring_items' => $expiringSoon->map(function($item) {
                return [
                    'batch_number' => $item->batch_number,
                    'quantity' => $item->quantity,
                    'expiry_date' => $item->expiry_date->format('Y-m-d'),
                    'days_remaining' => $item->expiry_date->diffInDays(now())
                ];
            }),
            'expired_items' => $expired->map(function($item) {
                return [
                    'batch_number' => $item->batch_number,
                    'quantity' => $item->quantity,
                    'expiry_date' => $item->expiry_date->format('Y-m-d'),
                    'days_expired' => now()->diffInDays($item->expiry_date)
                ];
            })
        ]);
    }

    // STOCK STATUS & ALERTS

    public function checkLowStock($id)
    {
        $user = Auth::user();
        $inventory = Inventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        if (!$inventory->min_stock_alert) {
            return response()->json(['is_low_stock' => false]);
        }
        
        return response()->json([
            'is_low_stock' => $inventory->quantity <= $inventory->min_stock_alert,
            'current_quantity' => $inventory->quantity,
            'min_stock_alert' => $inventory->min_stock_alert
        ]);
    }

    public function getStockStatus($id)
    {
        $user = Auth::user();
        $inventory = Inventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $status = 'adequate';
        $alerts = [];

        // Check low stock
        if ($inventory->min_stock_alert && $inventory->quantity <= $inventory->min_stock_alert) {
            $status = 'low';
            $alerts[] = 'Stock level is below minimum threshold';
        }

        // Check expired items
        $hasExpired = $inventory->purchaseItems()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', now())
            ->exists();

        if ($hasExpired) {
            $status = 'critical';
            $alerts[] = 'Contains expired items';
        }

        // Check expiring items
        $hasExpiring = $inventory->purchaseItems()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>', now())
            ->where('expiry_date', '<=', now()->addDays(7))
            ->exists();

        if ($hasExpiring && $status === 'adequate') {
            $status = 'warning';
            $alerts[] = 'Items expiring within 7 days';
        }

        return response()->json([
            'status' => $status,
            'current_quantity' => $inventory->quantity,
            'min_stock_alert' => $inventory->min_stock_alert,
            'alerts' => $alerts
        ]);
    }

    // BUSINESS-WIDE REPORTS

    public function getAllExpiringItems(Request $request)
    {
        $user = Auth::user();
        $branchId = $request->get('branch_id', $user->branch_id);
        $days = $request->get('days', 30);

        $query = Inventory::where('business_id', $user->business_id);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $inventories = $query->with('purchaseItems')->get();
        $expiringItems = [];

        foreach ($inventories as $inventory) {
            $items = $inventory->purchaseItems()
                ->whereNotNull('expiry_date')
                ->where('expiry_date', '>', now())
                ->where('expiry_date', '<=', now()->addDays($days))
                ->orderBy('expiry_date', 'asc')
                ->get();

            foreach ($items as $item) {
                $expiringItems[] = [
                    'inventory_id' => $inventory->id,
                    'item_name' => $inventory->item_name,
                    'category' => $inventory->category,
                    'batch_number' => $item->batch_number,
                    'quantity' => $item->quantity,
                    'expiry_date' => $item->expiry_date->format('Y-m-d'),
                    'days_remaining' => $item->expiry_date->diffInDays(now())
                ];
            }
        }

        usort($expiringItems, function($a, $b) {
            return $a['days_remaining'] <=> $b['days_remaining'];
        });

        return response()->json($expiringItems);
    }

    public function getLowStockItems(Request $request)
    {
        $user = Auth::user();
        $branchId = $request->get('branch_id', $user->branch_id);

        $query = Inventory::where('business_id', $user->business_id)
            ->whereNotNull('min_stock_alert')
            ->whereRaw('quantity <= min_stock_alert');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $items = $query->with('supplier')->get()->map(function($item) {
            return [
                'id' => $item->id,
                'item_name' => $item->item_name,
                'category' => $item->category,
                'current_quantity' => $item->quantity,
                'min_stock_alert' => $item->min_stock_alert,
                'shortage' => $item->min_stock_alert - $item->quantity,
                'supplier' => $item->supplier->name ?? 'N/A'
            ];
        });

        return response()->json($items);
    }
}