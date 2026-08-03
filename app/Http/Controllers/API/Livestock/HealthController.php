<?php

namespace App\Http\Controllers\API\Livestock;

use App\Http\Controllers\Controller;
use App\Models\Livestock\HealthSchedule;
use App\Models\Livestock\Treatment;
use Illuminate\Http\Request;

class HealthController extends Controller
{
    /**
     * List health schedules
     *
     * Returns a list of health schedules, optionally filtered by status or date range.
     *
     * @group Health Management
     * @queryParam status string Filter by schedule status. Example: pending
     * @queryParam start_date date Filter schedules from this date. Example: 2025-10-01
     * @queryParam end_date date Filter schedules up to this date. Example: 2025-10-31
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "type": "vaccination",
     *     "scheduled_date": "2025-10-06",
     *     "status": "pending",
     *     "animal_ids": [1,2,3],
     *     "administrator": {
     *         "id": 1,
     *         "name": "Admin"
     *     }
     *   }
     * ]
     */
    public function schedules(Request $request)
    {
        $user = auth()->user();
        $query = HealthSchedule::with(['administrator:id,name'])->where('business_id', $user->business_id);

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('scheduled_date', [$request->start_date, $request->end_date]);
        }

        $schedules = $query->orderBy('scheduled_date')->get();
        return response()->json($schedules);
    }

    /**
     * Create a health schedule
     *
     * Adds a new health schedule for animals.
     *
     * @group Health Management
     * @bodyParam type string required Type of schedule. Must be one of: vaccination, deworming, checkup. Example: vaccination
     * @bodyParam scheduled_date date required Date for the schedule. Example: 2025-10-06
     * @bodyParam animal_ids array required List of animal IDs. Example: [1,2,3]
     *
     * @response 201 {
     *   "id": 1,
     *   "type": "vaccination",
     *   "scheduled_date": "2025-10-06",
     *   "status": "pending",
     *   "animal_ids": [1,2,3],
     *   "administrator_id": 1
     * }
     */
    public function storeSchedule(Request $request)
    {
        $request->validate([
            'type' => 'required|in:vaccination,deworming,checkup',
            'scheduled_date' => 'required|date',
            'animal_ids' => 'required|array'
        ]);

        $user = auth()->user();
        $data = $request->all();
        $data['business_id'] = $user->business_id;
        $data['branch_id'] = $user->branch_id;

        $schedule = HealthSchedule::create($data);
        return response()->json($schedule, 201);
    }

    /**
     * List treatments
     *
     * Returns a list of treatments, optionally filtered by animal or date range.
     *
     * @group Health Management
     * @queryParam animal_id integer Filter treatments by animal ID. Example: 1
     * @queryParam start_date date Filter treatments from this date. Example: 2025-10-01
     * @queryParam end_date date Filter treatments up to this date. Example: 2025-10-31
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "animal_id": 1,
     *     "treatment": "Deworming",
     *     "date": "2025-10-06",
     *     "diagnosis": "Parasites",
     *     "medication": "Dewormer",
     *     "dosage": "2 tablets",
     *     "cost": 20,
     *     "veterinarian": "Dr. Smith",
     *     "follow_up_date": "2025-10-13",
     *     "administered_by": 1,
     *     "notes": "Healthy after treatment",
     *     "animal": {
     *         "id": 1,
     *         "tag_id": "COW123"
     *     },
     *     "administrator": {
     *         "id": 1,
     *         "name": "Admin"
     *     }
     *   }
     * ]
     */
    public function treatments(Request $request)
    {
        $user = auth()->user();
        $query = Treatment::with(['animal', 'administrator:id'])->where('business_id', $user->business_id);

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->has('animal_id')) {
            $query->where('animal_id', $request->animal_id);
        }
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $treatments = $query->orderBy('date', 'desc')->get();
        return response()->json($treatments);
    }

    /**
     * Store a treatment record
     *
     * Adds a treatment record for a specific animal.
     *
     * @group Health Management
     * @bodyParam animal_id integer required ID of the animal. Example: 1
     * @bodyParam treatment string required Treatment description. Example: Deworming
     * @bodyParam date date required Date of treatment. Example: 2025-10-06
     * @bodyParam diagnosis string Optional diagnosis. Example: Parasites
     * @bodyParam medication string Optional medication used. Example: Dewormer
     * @bodyParam dosage string Optional dosage. Example: 2 tablets
     * @bodyParam cost numeric Optional cost of treatment. Example: 20
     * @bodyParam veterinarian string Optional veterinarian name. Example: Dr. Smith
     * @bodyParam follow_up_date date Optional follow-up date. Example: 2025-10-13
     * @bodyParam notes string Optional notes. Example: Animal is healthy
     *
     * @response 201 {
     *   "id": 1,
     *   "animal_id": 1,
     *   "treatment": "Deworming",
     *   "date": "2025-10-06",
     *   "diagnosis": "Parasites",
     *   "medication": "Dewormer",
     *   "dosage": "2 tablets",
     *   "cost": 20,
     *   "veterinarian": "Dr. Smith",
     *   "follow_up_date": "2025-10-13",
     *   "administered_by": 1,
     *   "notes": "Healthy after treatment"
     * }
     */
    public function storeTreatment(Request $request)
    {
        $request->validate([
            'animal_id' => 'required|exists:livestocks,id',
            'treatment' => 'required',
            'date' => 'required|date'
        ]);

        $user = auth()->user();
        $data = $request->all();
        $data['business_id'] = $user->business_id;
        $data['branch_id'] = $user->branch_id;
        $data['administered_by'] = $user->id;
        
        // Convert animal_id to integer
        if (isset($data['animal_id'])) {
            $data['animal_id'] = (int) $data['animal_id'];
        }
        
        // Convert numeric fields
        if (isset($data['cost']) && $data['cost'] !== '' && $data['cost'] !== null) {
            $data['cost'] = (float) $data['cost'];
        }

        $treatment = Treatment::create($data);
        
        // Load relationships
        $treatment->load(['animal', 'administrator']);

        return response()->json($treatment, 201);
    }

    //add delete and update methods below
    public function updateTreatment(Request $request, $id)
    {
        $treatment = Treatment::findOrFail($id);

        $request->validate([
            'animal_id' => 'exists:livestocks,id',
            'date' => 'date'
        ]);

        $data = $request->all();
        
        // Convert animal_id to integer if provided
        if (isset($data['animal_id'])) {
            $data['animal_id'] = (int) $data['animal_id'];
        }
        
        // Convert numeric fields
        if (isset($data['cost']) && $data['cost'] !== '' && $data['cost'] !== null) {
            $data['cost'] = (float) $data['cost'];
        }

        $treatment->update($data);
        
        // Load relationships
        $treatment->load(['animal', 'administrator']);

        return response()->json($treatment);
    }

    public function destroyTreatment($id)
    {
        $treatment = Treatment::findOrFail($id);
        $treatment->delete();

        return response()->json(null, 204);
    }
}
