<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Feed;
use App\Models\FeedConsumption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FeedController extends Controller
{
    /**
     * List all feed items
     *
     * Returns a list of all feed items in the system.
     *
     * @group Feed Management
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "name": "Corn Feed",
     *     "quantity": 100
     *   }
     * ]
     */
    public function index()
    {
        $feed = Feed::orderBy('name')->get();
        return response()->json($feed);
    }

    /**
     * Add a new feed item
     *
     * Creates a new feed item in the system.
     *
     * @group Feed Management
     * @bodyParam name string required Name of the feed. Example: Corn Feed
     * @bodyParam quantity numeric required Quantity of the feed. Example: 100
     *
     * @response 201 {
     *   "id": 1,
     *   "name": "Corn Feed",
     *   "quantity": 100
     * }
     */
    public function store(Request $request)
    {
        

        $request->validate([
            'name' => 'required|string|max:255',
            'quantity' => 'required|numeric'
        ]);

        $feed = Feed::create($request->all());


        return response()->json($feed, 201);
    }

    /**
     * Update a feed item
     *
     * Updates an existing feed item.
     *
     * @group Feed Management
     * @urlParam id integer required Feed ID. Example: 1
     * @bodyParam name string Name of the feed. Example: Corn Feed
     * @bodyParam quantity numeric Quantity of the feed. Example: 120
     *
     * @response 200 {
     *   "id": 1,
     *   "name": "Corn Feed",
     *   "quantity": 120
     * }
     */
    public function update(Request $request, $id)
    {
        $feed = Feed::findOrFail($id);
        $feed->update($request->all());
        return response()->json($feed);
    }

    /**
     * Get feed consumption records
     *
     * Returns feed consumption records, optionally filtered by date range or animal group.
     *
     * @group Feed Management
     * @queryParam start_date date Filter consumption from this date. Example: 2025-10-01
     * @queryParam end_date date Filter consumption up to this date. Example: 2025-10-31
     * @queryParam animal_group string Filter by animal group. Example: cows
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "feed_id": 1,
     *     "quantity": 50,
     *     "date": "2025-10-06",
     *     "animal_group": "cows",
     *     "feed": {
     *         "id": 1,
     *         "name": "Corn Feed"
     *     },
     *     "recorder": {
     *         "id": 1,
     *         "name": "Admin"
     *     }
     *   }
     * ]
     */
    public function consumption(Request $request)
    {
        $query = FeedConsumption::with(['feed', 'recorder:id,name']);

        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }
        if ($request->has('animal_group')) {
            $query->where('animal_group', $request->animal_group);
        }

        $consumption = $query->orderBy('date', 'desc')->get();
        return response()->json($consumption);
    }

    public function destroy($id)
    {
        Feed::findOrFail($id)->delete();
        return response()->json(['message' => 'Feed deleted successfully']);
    }
}
