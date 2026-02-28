<?php

namespace App\Http\Controllers;

use App\Models\FeedInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;


class FeedInventoryController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $user = Auth::user();
        $feeds = FeedInventory::where('branch_id', $user->branch_id)
            ->where('business_id', $user->business_id)
            ->get();
        return response()->json($feeds);
    }

    public function store(Request $request)
    {
        $request->validate([
            'feed_type'=>'required|string',
            'nutritional_info'=>'nullable|array',
            'quantity'=>'required|numeric',
            'unit'=>'required|string',
            'cost_per_unit'=>'required|numeric',
            'supplier_id'=>'required|exists:suppliers,id',
            'min_stock_alert'=>'nullable|numeric',
        ]);

        $user = Auth::user();
        $feed = FeedInventory::create([
            'user_id'=>$user->id,
            'branch_id'=>$user->branch_id,
            'business_id'=>$user->business_id,
            'feed_type'=>$request->feed_type,
            'nutritional_info'=>$request->nutritional_info,
            'quantity'=>$request->quantity,
            'unit'=>$request->unit,
            'cost_per_unit'=>$request->cost_per_unit,
            'supplier_id'=>$request->supplier_id,
            'min_stock_alert'=>$request->min_stock_alert
        ]);

        return response()->json($feed, 201);
    }

    public function show($id)
    {
        $user = Auth::user();
        $feed = FeedInventory::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        return response()->json($feed);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $feed = FeedInventory::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $feed->update($request->only([
            'feed_type','nutritional_info','quantity','unit','cost_per_unit','supplier_id','min_stock_alert'
        ]));

        return response()->json($feed);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $feed = FeedInventory::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        $feed->delete();
        return response()->json(['message'=>'Feed deleted']);
    }

    // FEED ALLOCATION & CONSUMPTION

    public function getTotalAllocated($id, Request $request)
    {
        $user = Auth::user();
        $feed = FeedInventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        
        $query = $feed->allocations();
        
        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }
        
        $total = $query->sum('quantity');

        return response()->json([
            'total_allocated' => $total,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ]
        ]);
    }

    public function getRemainingQuantity($id, Request $request)
    {
        $user = Auth::user();
        $feed = FeedInventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        
        $query = $feed->allocations();
        
        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }
        
        $allocated = $query->sum('quantity');
        $remaining = $feed->quantity - $allocated;

        return response()->json([
            'current_quantity' => $feed->quantity,
            'allocated' => $allocated,
            'remaining' => $remaining,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ]
        ]);
    }

    public function checkMinStock($id)
    {
        $user = Auth::user();
        $feed = FeedInventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        if (!$feed->min_stock_alert) {
            return response()->json([
                'is_below_min_stock' => false,
                'message' => 'No minimum stock alert set'
            ]);
        }
        
        $isBelowMin = $feed->quantity <= $feed->min_stock_alert;

        return response()->json([
            'is_below_min_stock' => $isBelowMin,
            'current_quantity' => $feed->quantity,
            'min_stock_alert' => $feed->min_stock_alert,
            'shortage' => $isBelowMin ? ($feed->min_stock_alert - $feed->quantity) : 0
        ]);
    }

    public function getAllocationCost($id, Request $request)
    {
        $user = Auth::user();
        $feed = FeedInventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        
        $query = $feed->allocations();
        
        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }
        
        $allocated = $query->sum('quantity');
        $totalCost = $allocated * ($feed->cost_per_unit ?? 0);

        return response()->json([
            'allocated_quantity' => $allocated,
            'cost_per_unit' => $feed->cost_per_unit,
            'total_cost' => round($totalCost, 2),
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ]
        ]);
    }

    public function getInventoryValue($id)
    {
        $user = Auth::user();
        $feed = FeedInventory::where('id', $id)
            ->where('business_id', $user->business_id)
            ->firstOrFail();

        $value = $feed->quantity * ($feed->cost_per_unit ?? 0);

        return response()->json([
            'quantity' => $feed->quantity,
            'cost_per_unit' => $feed->cost_per_unit,
            'inventory_value' => round($value, 2)
        ]);
    }
}