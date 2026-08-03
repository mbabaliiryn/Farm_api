<?php

namespace App\Http\Controllers\API\Poultry;

use App\Http\Controllers\Controller;
use App\Models\Poultry\Flock;
use Illuminate\Http\Request;

class FlockController extends Controller
{
    public function index(Request $request)
    {
        $query = Flock::query();
        
        if ($request->has('business_id')) {
            $query->where('business_id', $request->business_id);
        }
        
        return response()->json($query->latest()->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // Add validation rules here based on schema
        ]);
        
        $flock = Flock::create($request->all());
        
        return response()->json($flock, 201);
    }

    public function show($id)
    {
        $flock = Flock::findOrFail($id);
        return response()->json($flock);
    }

    public function update(Request $request, $id)
    {
        $flock = Flock::findOrFail($id);
        $flock->update($request->all());
        return response()->json($flock);
    }

    public function destroy($id)
    {
        $flock = Flock::findOrFail($id);
        $flock->delete();
        return response()->json(null, 204);
    }
}