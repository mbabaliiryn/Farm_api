<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    /**
     * List inventory items
     *
     * Returns a list of inventory items. You can filter by category.
     *
     * @group Inventory Management
     * @queryParam category string Filter items by category. Example: feed
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "name": "Corn Feed",
     *     "category": "feed",
     *     "quantity": 50
     *   }
     * ]
     */
    public function index(Request $request)
    {
        $query = Inventory::query();

        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        $inventory = $query->orderBy('name')->get();
        return response()->json($inventory);
    }

    /**
     * Add a new inventory item
     *
     * Creates a new item in the inventory.
     *
     * @group Inventory Management
     * @bodyParam name string required Name of the item. Example: Corn Feed
     * @bodyParam category string Optional category of the item. Example: feed
     * @bodyParam quantity numeric required Quantity of the item. Example: 50
     *
     * @response 201 {
     *   "id": 1,
     *   "name": "Corn Feed",
     *   "category": "feed",
     *   "quantity": 50
     * }
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'quantity' => 'required|numeric'
        ]);

        $item = Inventory::create($request->all());
        return response()->json($item, 201);
    }

    /**
     * Update an inventory item
     *
     * Updates the details of an existing inventory item.
     *
     * @group Inventory Management
     * @urlParam id integer required The ID of the inventory item. Example: 1
     * @bodyParam name string Name of the item. Example: Corn Feed
     * @bodyParam category string Optional category of the item. Example: feed
     * @bodyParam quantity numeric Quantity of the item. Example: 50
     *
     * @response 200 {
     *   "id": 1,
     *   "name": "Corn Feed",
     *   "category": "feed",
     *   "quantity": 50
     * }
     */
    public function update(Request $request, $id)
    {
        $item = Inventory::findOrFail($id);
        $item->update($request->all());
        return response()->json($item);
    }
}
