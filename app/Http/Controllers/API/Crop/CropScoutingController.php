<?php

namespace App\Http\Controllers\API\Crop;

use App\Http\Controllers\Controller;
use App\Models\Crop\CropScouting;
use Illuminate\Http\Request;

class CropScoutingController extends Controller
{
    public function index(Request $request)
    {
        $query = CropScouting::query();
        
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
        
        $cropScouting = CropScouting::create($request->all());
        
        return response()->json($cropScouting, 201);
    }

    public function show($id)
    {
        $cropScouting = CropScouting::findOrFail($id);
        return response()->json($cropScouting);
    }

    public function update(Request $request, $id)
    {
        $cropScouting = CropScouting::findOrFail($id);
        $cropScouting->update($request->all());
        return response()->json($cropScouting);
    }

    public function destroy($id)
    {
        $cropScouting = CropScouting::findOrFail($id);
        $cropScouting->delete();
        return response()->json(null, 204);
    }
}