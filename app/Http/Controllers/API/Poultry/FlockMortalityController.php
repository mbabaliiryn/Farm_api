<?php

namespace App\Http\Controllers\API\Poultry;

use App\Http\Controllers\Controller;
use App\Models\Poultry\FlockMortality;
use Illuminate\Http\Request;

class FlockMortalityController extends Controller
{
    public function index(Request $request)
    {
        $query = FlockMortality::query();
        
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
        
        $flockMortality = FlockMortality::create($request->all());
        
        return response()->json($flockMortality, 201);
    }

    public function show($id)
    {
        $flockMortality = FlockMortality::findOrFail($id);
        return response()->json($flockMortality);
    }

    public function update(Request $request, $id)
    {
        $flockMortality = FlockMortality::findOrFail($id);
        $flockMortality->update($request->all());
        return response()->json($flockMortality);
    }

    public function destroy($id)
    {
        $flockMortality = FlockMortality::findOrFail($id);
        $flockMortality->delete();
        return response()->json(null, 204);
    }
}