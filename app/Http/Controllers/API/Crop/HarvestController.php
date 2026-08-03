<?php

namespace App\Http\Controllers\API\Crop;

use App\Http\Controllers\Controller;
use App\Models\Crop\Harvest;
use Illuminate\Http\Request;

class HarvestController extends Controller
{
    public function index(Request $request)
    {
        $query = Harvest::query();
        
        if ($request->has('business_id')) {
            $query->whereHas('cropCycle.field', function ($q) use ($request) {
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
        
        $harvest = Harvest::create($request->all());
        
        return response()->json($harvest, 201);
    }

    public function show($id)
    {
        $harvest = Harvest::findOrFail($id);
        return response()->json($harvest);
    }

    public function update(Request $request, $id)
    {
        $harvest = Harvest::findOrFail($id);
        $harvest->update($request->all());
        return response()->json($harvest);
    }

    public function destroy($id)
    {
        $harvest = Harvest::findOrFail($id);
        $harvest->delete();
        return response()->json(null, 204);
    }
}