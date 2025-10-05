<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Livestock;
use App\Models\AnimalRecord;
use Illuminate\Http\Request;

class LivestockController extends Controller
{
    public function index(Request $request)
    {
        $query = Livestock::with('location');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('species')) {
            $query->where('species', $request->species);
        }

        $livestock = $query->paginate($request->get('limit', 50));
        return response()->json($livestock);
    }

    public function show($id)
    {
        $animal = Livestock::with('location')->findOrFail($id);
        return response()->json($animal);
    }

    public function store(Request $request)
    {
        $request->validate([
            'tag_id' => 'required|unique:livestock',
            'species' => 'required',
            'gender' => 'required|in:male,female'
        ]);

        $animal = Livestock::create($request->all());
        return response()->json($animal, 201);
    }

    public function update(Request $request, $id)
    {
        $animal = Livestock::findOrFail($id);
        $animal->update($request->all());
        return response()->json($animal);
    }

    public function destroy($id)
    {
        Livestock::findOrFail($id)->delete();
        return response()->json(['message' => 'Animal deleted successfully']);
    }

    public function getRecords($id, Request $request)
    {
        $query = AnimalRecord::where('animal_id', $id)->with('recorder:id,name');

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $records = $query->orderBy('date', 'desc')->get();
        return response()->json($records);
    }

    public function storeRecord($id, Request $request)
    {
        $request->validate([
            'type' => 'required|in:health,breeding,growth,weight',
            'date' => 'required|date'
        ]);

        $record = AnimalRecord::create([
            'animal_id' => $id,
            'type' => $request->type,
            'date' => $request->date,
            'details' => $request->details,
            'notes' => $request->notes,
            'recorded_by' => \Auth::id()
        ]);

        return response()->json($record, 201);
    }
}