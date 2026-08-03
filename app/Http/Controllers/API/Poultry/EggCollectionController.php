<?php

namespace App\Http\Controllers\API\Poultry;

use App\Http\Controllers\Controller;
use App\Models\Poultry\EggCollection;
use Illuminate\Http\Request;

class EggCollectionController extends Controller
{
    public function index(Request $request)
    {
        $query = EggCollection::query();
        
        if ($request->has('business_id')) {
            $query->whereHas('flock', function ($q) use ($request) {
                $q->where('business_id', $request->business_id);
            });
        }
        
        return response()->json($query->latest()->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // Add validation rules here based on schema
        ]);
        
        $eggCollection = EggCollection::create($request->all());
        
        return response()->json($eggCollection, 201);
    }

    public function show($id)
    {
        $eggCollection = EggCollection::findOrFail($id);
        return response()->json($eggCollection);
    }

    public function update(Request $request, $id)
    {
        $eggCollection = EggCollection::findOrFail($id);
        $eggCollection->update($request->all());
        return response()->json($eggCollection);
    }

    public function destroy($id)
    {
        $eggCollection = EggCollection::findOrFail($id);
        $eggCollection->delete();
        return response()->json(null, 204);
    }
}