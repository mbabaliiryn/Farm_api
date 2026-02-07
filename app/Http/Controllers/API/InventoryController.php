<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Inventory::where('business_id', $user->business_id);

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        $inventory = $query->orderBy('name')->get();
        return response()->json($inventory);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'quantity' => 'required|numeric'
        ]);

        $user = auth()->user();
        $data = $request->all();
        $data['business_id'] = $user->business_id;
        $data['branch_id'] = $user->branch_id;

        $item = Inventory::create($data);
        return response()->json($item, 201);
    }

    
    public function updateInventory(Request $request, $id)
    {
        // Determine target id: prefer route param, fall back to request body
        $targetId = $id;
        if (empty($targetId) || $targetId === 'undefined') {
            $targetId = $request->input('id');
        }

        // Normalize string 'undefined' and empty values
        if (is_string($targetId)) {
            $targetId = trim($targetId);
            if ($targetId === '' || strtolower($targetId) === 'undefined') {
                $targetId = null;
            }
        }

        if (empty($targetId)) {
            return response()->json(['error' => 'No valid id provided for update'], 400);
        }

        // Validate incoming fields
        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'quantity' => 'sometimes|required|numeric',
            'category' => 'sometimes|nullable|string|max:255',
            'unit' => 'sometimes|nullable|string|max:50',
            'cost_per_unit' => 'sometimes|nullable|numeric',
            'supplier' => 'sometimes|nullable|string|max:255',
            'reorder_level' => 'sometimes|nullable|numeric',
            'expiry_date' => 'sometimes|nullable|date',
            'last_restocked' => 'sometimes|nullable|date',
        ]);

        try {
            $inventory = Inventory::findOrFail($targetId);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Inventory item not found'], 404);
        }

        // Update only allowed fields to avoid mass-assignment surprises
        $inventory->update($request->only(['name','category','quantity','unit','cost_per_unit','supplier','reorder_level','expiry_date','last_restocked']));

        return response()->json($inventory);
    }

    /**
     * Remove the specified inventory item or multiple items.
     */
    public function destroy(Request $request, $id = null)
    {
        // Batch delete when an array of items is provided
        if ($request->has('items') && is_array($request->items)) {
            $deleted = 0;
            foreach ($request->items as $it) {
                if (isset($it['id'])) {
                    $inv = Inventory::find($it['id']);
                    if ($inv) {
                        $inv->delete();
                        $deleted++;
                    }
                }
            }
            return response()->json(['message' => "Deleted {$deleted} items"], 200);
        }

        // Single delete (id may be passed as route parameter)
        $targetId = $id ?? $request->input('id');
        if (!$targetId) {
            return response()->json(['error' => 'No id provided'], 400);
        }

        $item = Inventory::findOrFail($targetId);
        $item->delete();

        return response()->json(['message' => 'Inventory item deleted successfully'], 200);
    }
}
