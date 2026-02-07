<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Livestock;
use App\Models\AnimalRecord;
use Illuminate\Http\Request;

class LivestockController extends Controller
{
    /**
     * List livestock
     *
     * Returns a paginated list of livestock. You can filter by status or species.
     *
     * @group Livestock Management
     * @queryParam status string Filter by livestock status. Example: active
     * @queryParam species string Filter by species. Example: cow
     * @queryParam limit integer Number of records per page. Default: 50
     *
     * @response 200 {
     *   "current_page": 1,
     *   "data": [
     *     {
     *       "id": 1,
     *       "tag_id": "COW123",
     *       "species": "cow",
     *       "gender": "female",
     *       "status": "active",
     *       "location": {
     *           "id": 1,
     *           "name": "Barn 1"
     *       }
     *     }
     *   ],
     *   "last_page": 1,
     *   "per_page": 50,
     *   "total": 1
     * }
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Livestock::with('location')->where('business_id', $user->business_id);

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('species')) {
            $query->where('species', $request->species);
        }

        $livestock = $query->paginate($request->get('limit', 50));
        return response()->json($livestock);
    }

    /**
     * Get livestock details
     *
     * Returns detailed information for a specific animal.
     *
     * @group Livestock Management
     * @urlParam id integer required The ID of the livestock. Example: 1
     *
     * @response 200 {
     *   "id": 1,
     *   "tag_id": "COW123",
     *   "species": "cow",
     *   "gender": "female",
     *   "status": "active",
     *   "location": {
     *       "id": 1,
     *       "name": "Barn 1"
     *   }
     * }
     */
    public function show($id)
    {
        $animal = Livestock::with('location')->findOrFail($id);
        return response()->json($animal);
    }

    /**
     * Create a new livestock
     *
     * Adds a new animal to the system.
     *
     * @group Livestock Management
     * @bodyParam tag_id string required Unique tag identifier. Example: COW123
     * @bodyParam species string required Species of the animal. Example: cow
     * @bodyParam gender string required Gender of the animal. Must be male or female. Example: female
     *
     * @response 201 {
     *   "id": 1,
     *   "tag_id": "COW123",
     *   "species": "cow",
     *   "gender": "female",
     *   "status": "active"
     * }
     */
    public function store(Request $request)
    {
        $request->validate([
            'tag_id' => 'required|unique:livestocks',
            'species' => 'required',
            'gender' => 'required|in:male,female'
        ]);

        $user = auth()->user();
        $data = $request->all();
        $data['business_id'] = $user->business_id;
        $data['branch_id'] = $user->branch_id;

        $animal = Livestock::create($data);
        return response()->json($animal, 201);
    }

    /**
     * Update livestock
     *
     * Updates information for a specific animal.
     *
     * @group Livestock Management
     * @urlParam id integer required The ID of the livestock. Example: 1
     * @bodyParam tag_id string Unique tag identifier. Example: COW123
     * @bodyParam species string Species of the animal. Example: cow
     * @bodyParam gender string Gender of the animal. Must be male or female. Example: female
     *
     * @response 200 {
     *   "id": 1,
     *   "tag_id": "COW123",
     *   "species": "cow",
     *   "gender": "female",
     *   "status": "active"
     * }
     */
    public function update(Request $request, $id)
    {
        $animal = Livestock::findOrFail($id);
        $animal->update($request->all());
        return response()->json($animal);
    }

    /**
     * Delete livestock
     *
     * Deletes an animal from the system.
     *
     * @group Livestock Management
     * @urlParam id integer required The ID of the livestock. Example: 1
     *
     * @response 200 {
     *   "message": "Animal deleted successfully"
     * }
     */
    public function destroy($id)
    {
        Livestock::findOrFail($id)->delete();
        return response()->json(['message' => 'Animal deleted successfully']);
    }

    /**
     * Get animal records
     *
     * Returns all records for a specific animal, optionally filtered by type.
     *
     * @group Livestock Management
     * @urlParam id integer required The ID of the livestock. Example: 1
     * @queryParam type string Filter records by type. Example: health
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "type": "health",
     *     "date": "2025-10-06",
     *     "details": "Vaccination",
     *     "notes": "Healthy",
     *     "recorded_by": 1,
     *     "recorder": {
     *         "id": 1,
     *         "name": "Admin"
     *     }
     *   }
     * ]
     */
    public function getRecords($id, Request $request)
    {
        $query = AnimalRecord::where('animal_id', $id)->with('recorder:id,name');

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $records = $query->orderBy('date', 'desc')->get();
        return response()->json($records);
    }

    /**
     * Store a new animal record
     *
     * Adds a record (health, breeding, growth, weight) for a specific animal.
     *
     * @group Livestock Management
     * @urlParam id integer required The ID of the livestock. Example: 1
     * @bodyParam type string required Type of record. Must be one of: health, breeding, growth, weight. Example: health
     * @bodyParam date date required Date of the record. Example: 2025-10-06
     * @bodyParam details string Optional details about the record. Example: Vaccination completed
     * @bodyParam notes string Optional notes. Example: Animal is healthy
     *
     * @response 201 {
     *   "id": 1,
     *   "animal_id": 1,
     *   "type": "health",
     *   "date": "2025-10-06",
     *   "details": "Vaccination",
     *   "notes": "Healthy",
     *   "recorded_by": 1
     * }
     */
    public function storeRecord($id, Request $request)
    {
        $request->validate([
            'type' => 'required|in:health,breeding,growth,weight',
            'date' => 'required|date'
        ]);

        $record = AnimalRecord::create([
            'animal_id' => $id,
            'type' => $request->type,
            'date' => $request->date,
            'details' => $request->details,
            'notes' => $request->notes,
            'recorded_by' => \Auth::id()
        ]);

        return response()->json($record, 201);
    }
}
