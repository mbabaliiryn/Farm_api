<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;


class LocationController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $user = Auth::user();
        $locations = Location::where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->get();
        return response()->json($locations);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'=>'required|string',
            'type'=>'required|string',
            'area_size'=>'nullable|numeric',
            'gps_coordinates'=>'nullable|string'
        ]);

        $user = Auth::user();
        $location = Location::create([
            'user_id'=>$user->id,
            'branch_id'=>$user->branch_id,
            'business_id'=>$user->business_id,
            'name'=>$request->name,
            'type'=>$request->type,
            'area_size'=>$request->area_size,
            'gps_coordinates'=>$request->gps_coordinates
        ]);

        return response()->json($location,201);
    }

    public function show($id)
    {
        $user = Auth::user();
        $location = Location::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        return response()->json($location);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $location = Location::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $location->update($request->only(['name','type','area_size','gps_coordinates']));
        return response()->json($location);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $location = Location::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        $location->delete();
        return response()->json(['message'=>'Location deleted']);
    }
}