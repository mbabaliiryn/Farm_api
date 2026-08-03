<?php

namespace App\Http\Controllers\API\Livestock;

use App\Http\Controllers\Controller;
use App\Models\Livestock\AnimalSale;
use App\Models\Livestock\Livestock;
use Illuminate\Http\Request;

class AnimalSaleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = AnimalSale::with(['animal:id,tag_id,species'])
            ->where('business_id', $user->business_id);

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('animalId')) {
            $query->where('animal_id', $request->integer('animalId'));
        }

        if ($request->filled('startDate') && $request->filled('endDate')) {
            $query->whereBetween('sale_date', [
                $request->string('startDate'),
                $request->string('endDate'),
            ]);
        }

        return response()->json($query->orderByDesc('sale_date')->get());
    }

    public function show(Request $request, string $id)
    {
        $user = $request->user();

        $sale = AnimalSale::with(['animal:id,tag_id,species'])
            ->where('id', $id)
            ->where('business_id', $user->business_id)
            ->when($user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->firstOrFail();

        return response()->json($sale);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'animal_id' => 'required|exists:livestocks,id',
            'sale_date' => 'required|date',
            'buyer_name' => 'required|string|max:255',
            'sale_price' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $user = $request->user();

        $animal = Livestock::where('id', $validated['animal_id'])
            ->where('business_id', $user->business_id)
            ->when($user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->firstOrFail();

        $sale = AnimalSale::create([
            ...$validated,
            'user_id' => $user->id,
            'business_id' => $user->business_id,
            'branch_id' => $user->branch_id,
        ]);

        $animal->update(['status' => 'sold']);

        return response()->json($sale, 201);
    }

    public function update(Request $request, string $id)
    {
        $user = $request->user();

        $sale = AnimalSale::where('id', $id)
            ->where('business_id', $user->business_id)
            ->when($user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->firstOrFail();

        $validated = $request->validate([
            'sale_date' => 'sometimes|date',
            'buyer_name' => 'sometimes|string|max:255',
            'sale_price' => 'sometimes|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $sale->update($validated);

        return response()->json($sale);
    }

    public function destroy(Request $request, string $id)
    {
        $user = $request->user();

        $sale = AnimalSale::where('id', $id)
            ->where('business_id', $user->business_id)
            ->when($user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->firstOrFail();

        $animalId = $sale->animal_id;
        $sale->delete();

        $remainingSales = AnimalSale::where('animal_id', $animalId)->count();
        if ($remainingSales === 0) {
            Livestock::where('id', $animalId)->update(['status' => 'active']);
        }

        return response()->json(['message' => 'Sale record deleted']);
    }
}
