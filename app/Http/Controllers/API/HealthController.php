<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\HealthSchedule;
use App\Models\Treatment;
use Illuminate\Http\Request;

class HealthController extends Controller
{
    public function schedules(Request $request)
    {
        $query = HealthSchedule::with(['administrator:id,name']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('scheduled_date', [$request->start_date, $request->end_date]);
        }

        $schedules = $query->orderBy('scheduled_date')->get();
        return response()->json($schedules);
    }

    public function storeSchedule(Request $request)
    {
        $request->validate([
            'type' => 'required|in:vaccination,deworming,checkup',
            'scheduled_date' => 'required|date',
            'animal_ids' => 'required|array'
        ]);

        $schedule = HealthSchedule::create($request->all());
        return response()->json($schedule, 201);
    }

    public function treatments(Request $request)
    {
        $query = Treatment::with(['animal', 'administrator:id,name']);

        if ($request->has('animal_id')) {
            $query->where('animal_id', $request->animal_id);
        }
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $treatments = $query->orderBy('date', 'desc')->get();
        return response()->json($treatments);
    }

    public function storeTreatment(Request $request)
    {
        $request->validate([
            'animal_id' => 'required|exists:livestock,id',
            'treatment' => 'required',
            'date' => 'required|date'
        ]);

        $treatment = Treatment::create([
            'animal_id' => $request->animal_id,
            'date' => $request->date,
            'diagnosis' => $request->diagnosis,
            'treatment' => $request->treatment,
            'medication' => $request->medication,
            'dosage' => $request->dosage,
            'cost' => $request->cost,
            'veterinarian' => $request->veterinarian,
            'follow_up_date' => $request->follow_up_date,
            'administered_by' => auth()->id(),
            'notes' => $request->notes
        ]);

        return response()->json($treatment, 201);
    }
}
