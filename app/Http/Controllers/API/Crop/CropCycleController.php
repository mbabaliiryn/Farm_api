<?php

namespace App\Http\Controllers\API\Crop;

use App\Http\Controllers\Controller;
use App\Models\Crop\CropCycle;
use Illuminate\Http\Request;

class CropCycleController extends Controller
{
    public function index(Request $request)
    {
        $query = CropCycle::query();
        
        if ($request->has('business_id')) {
            $query->whereHas('field', function ($q) use ($request) {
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
        
        $cropCycle = CropCycle::create($request->all());
        
        return response()->json($cropCycle, 201);
    }

    public function show($id)
    {
        $cropCycle = CropCycle::findOrFail($id);
        return response()->json($cropCycle);
    }

    public function update(Request $request, $id)
    {
        $cropCycle = CropCycle::findOrFail($id);
        $cropCycle->update($request->all());
        return response()->json($cropCycle);
    }

    public function destroy($id)
    {
        $cropCycle = CropCycle::findOrFail($id);
        $cropCycle->delete();
        return response()->json(null, 204);
    }
}