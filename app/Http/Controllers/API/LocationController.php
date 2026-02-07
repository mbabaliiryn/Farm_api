<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Livestock;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $query = Location::where('business_id', $user->business_id);
        
        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        $locations = $query->orderBy('name')->get();
        return response()->json($locations);
    }

    public function show($id)
    {
        $location = Location::findOrFail($id);
        $animals = Livestock::where('location_id', $id)
            ->where('status', 'active')
            ->get();

        return response()->json([
            'location' => $location,
            'animals' => $animals
        ]);
    }

    public function assign(Request $request)
    {
        $request->validate([
            'animal_ids' => 'required|array',
            'location_id' => 'required|exists:locations,id'
        ]);

        Livestock::whereIn('id', $request->animal_ids)
            ->update(['location_id' => $request->location_id]);

        $location = Location::find($request->location_id);
        $location->current_occupancy = Livestock::where('location_id', $request->location_id)
            ->where('status', 'active')
            ->count();
        $location->save();

        return response()->json(['message' => 'Animals assigned successfully']);
    }
}

    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'name' => 'required|unique:locations',
    //         'type' => 'required|in:pasture,pen,shelter',
    //         'capacity' => 'required|integer|min:1',
    //         'area' => 'nullable|numeric'
    //     ]);

    //     $location = Location::create($request->all());
    //     return response()->json($location, 201);
    // }