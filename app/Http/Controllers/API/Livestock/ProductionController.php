<?php

namespace App\Http\Controllers\API\Livestock;

use App\Http\Controllers\Controller;
use App\Models\Livestock\Production;
use Illuminate\Http\Request;

class ProductionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Production::with(['animal:id,tag_id,species'])
            ->where('business_id', $user->business_id);

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('animalId')) {
            $query->where('animal_id', $request->integer('animalId'));
        }

        if ($request->filled('productionType')) {
            $query->where('production_type', $request->string('productionType'));
        }

        if ($request->filled('startDate') && $request->filled('endDate')) {
            $query->whereBetween('date', [
                $request->string('startDate'),
                $request->string('endDate'),
            ]);
        }

        return response()->json($query->orderByDesc('date')->get());
    }

    public function show(Request $request, string $id)
    {
        $user = $request->user();

        $record = Production::with(['animal:id,tag_id,species'])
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
            'production_type' => 'required|string|max:255',
            'date' => 'required|date',
            'quantity' => 'required|numeric|min:0.01',
            'unit' => 'required|string|max:50',
            'quality_grade' => 'nullable|string|max:255',
            'sold_quantity' => 'nullable|numeric|min:0',
            'price_per_unit' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $user = $request->user();

        $soldQuantity = (float) ($validated['sold_quantity'] ?? 0);
        $pricePerUnit = (float) ($validated['price_per_unit'] ?? 0);
        $revenue = $soldQuantity > 0 && $pricePerUnit > 0 ? $soldQuantity * $pricePerUnit : 0;

        $record = Production::create([
            ...$validated,
            'user_id' => $user->id,
            'business_id' => $user->business_id,
            'branch_id' => $user->branch_id,
            'recorded_by' => $user->id,
            'revenue' => $revenue,
        ]);

        return response()->json($record, 201);
    }

    public function update(Request $request, string $id)
    {
        $user = $request->user();

        $record = Production::where('id', $id)
            ->where('business_id', $user->business_id)
            ->when($user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->firstOrFail();

        $validated = $request->validate([
            'animal_id' => 'sometimes|exists:livestocks,id',
            'production_type' => 'sometimes|string|max:255',
            'date' => 'sometimes|date',
            'quantity' => 'sometimes|numeric|min:0.01',
            'unit' => 'sometimes|string|max:50',
            'quality_grade' => 'nullable|string|max:255',
            'sold_quantity' => 'nullable|numeric|min:0',
            'price_per_unit' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $record->update($validated);

        $soldQuantity = (float) ($record->sold_quantity ?? 0);
        $pricePerUnit = (float) ($record->price_per_unit ?? 0);
        $record->revenue = $soldQuantity > 0 && $pricePerUnit > 0 ? $soldQuantity * $pricePerUnit : 0;
        $record->save();

        return response()->json($record);
    }

    public function destroy(Request $request, string $id)
    {
        $user = $request->user();

        $record = Production::where('id', $id)
            ->where('business_id', $user->business_id)
            ->when($user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->firstOrFail();

        $record->delete();

        return response()->json(['message' => 'Production record deleted']);
    }
}
