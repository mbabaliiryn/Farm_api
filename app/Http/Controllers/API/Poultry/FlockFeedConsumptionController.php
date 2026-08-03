<?php

namespace App\Http\Controllers\API\Poultry;

use App\Http\Controllers\Controller;
use App\Models\Poultry\FlockFeedConsumption;
use Illuminate\Http\Request;

class FlockFeedConsumptionController extends Controller
{
    public function index(Request $request)
    {
        $query = FlockFeedConsumption::query();
        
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
        
        $flockFeedConsumption = FlockFeedConsumption::create($request->all());
        
        return response()->json($flockFeedConsumption, 201);
    }

    public function show($id)
    {
        $flockFeedConsumption = FlockFeedConsumption::findOrFail($id);
        return response()->json($flockFeedConsumption);
    }

    public function update(Request $request, $id)
    {
        $flockFeedConsumption = FlockFeedConsumption::findOrFail($id);
        $flockFeedConsumption->update($request->all());
        return response()->json($flockFeedConsumption);
    }

    public function destroy($id)
    {
        $flockFeedConsumption = FlockFeedConsumption::findOrFail($id);
        $flockFeedConsumption->delete();
        return response()->json(null, 204);
    }
}