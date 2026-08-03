<?php

namespace App\Http\Controllers\API\Livestock;

use App\Http\Controllers\Controller;
use App\Models\Livestock\AnimalReproductionRecord;
use Illuminate\Http\Request;

class ReproductionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = AnimalReproductionRecord::with(['animal:id,tag_id,species'])
            ->where('business_id', $user->business_id);

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('animalId')) {
            $query->where('animal_id', $request->integer('animalId'));
        }

        if ($request->filled('status')) {
            $query->where('pregnancy_status', $request->string('status'));
        }

        return response()->json($query->orderByDesc('breeding_date')->get());
    }

    public function show(Request $request, string $id)
    {
        $user = $request->user();

        $record = AnimalReproductionRecord::with(['animal:id,tag_id,species'])
            ->where('id', $id)
            ->where('business_id', $user->business_id)
            ->when($user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->firstOrFail();

        return response()->json($record);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'animal_id' => 'required|exists:livestocks,id',
            'breeding_date' => 'nullable|date',
            'pregnancy_check_date' => 'nullable|date',
            'pregnancy_status' => 'nullable|string|in:pregnant,not_pregnant',
            'expected_delivery_date' => 'nullable|date',
            'delivery_date' => 'nullable|date',
            'offspring_count' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $user = $request->user();

        $record = AnimalReproductionRecord::create([
            ...$validated,
            'user_id' => $user->id,
            'business_id' => $user->business_id,
            'branch_id' => $user->branch_id ?? 0,
        ]);

        return response()->json($record, 201);
    }

    public function update(Request $request, string $id)
    {
        $user = $request->user();

        $record = AnimalReproductionRecord::where('id', $id)
            ->where('business_id', $user->business_id)
            ->when($user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->firstOrFail();

        $validated = $request->validate([
            'animal_id' => 'sometimes|exists:livestocks,id',
            'breeding_date' => 'nullable|date',
            'pregnancy_check_date' => 'nullable|date',
            'pregnancy_status' => 'nullable|string|in:pregnant,not_pregnant',
            'expected_delivery_date' => 'nullable|date',
            'delivery_date' => 'nullable|date',
            'offspring_count' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $record->update($validated);

        return response()->json($record);
    }

    public function destroy(Request $request, string $id)
    {
        $user = $request->user();

        $record = AnimalReproductionRecord::where('id', $id)
            ->where('business_id', $user->business_id)
            ->when($user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->firstOrFail();

        $record->delete();

        return response()->json(['message' => 'Reproduction record deleted']);
    }
}
