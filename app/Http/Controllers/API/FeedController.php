<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Feed;
use App\Models\FeedConsumption;
use Illuminate\Http\Request;

class FeedController extends Controller
{
    public function index()
    {
        $feed = Feed::orderBy('name')->get();
        return response()->json($feed);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'quantity' => 'required|numeric'
        ]);

        $feed = Feed::create($request->all());
        return response()->json($feed, 201);
    }

    public function update(Request $request, $id)
    {
        $feed = Feed::findOrFail($id);
        $feed->update($request->all());
        return response()->json($feed);
    }

    public function consumption(Request $request)
    {
        $query = FeedConsumption::with(['feed', 'recorder:id,name']);

        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }
        if ($request->has('animal_group')) {
            $query->where('animal_group', $request->animal_group);
        }

        $consumption = $query->orderBy('date', 'desc')->get();
        return response()->json($consumption);
    }
}
