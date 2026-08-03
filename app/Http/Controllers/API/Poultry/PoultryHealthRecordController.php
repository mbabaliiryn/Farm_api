<?php

namespace App\Http\Controllers\API\Poultry;

use App\Http\Controllers\Controller;
use App\Models\Poultry\PoultryHealthRecord;
use Illuminate\Http\Request;

class PoultryHealthRecordController extends Controller
{
    public function index(Request $request)
    {
        $query = PoultryHealthRecord::query();
        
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
        
        $poultryHealthRecord = PoultryHealthRecord::create($request->all());
        
        return response()->json($poultryHealthRecord, 201);
    }

    public function show($id)
    {
        $poultryHealthRecord = PoultryHealthRecord::findOrFail($id);
        return response()->json($poultryHealthRecord);
    }

    public function update(Request $request, $id)
    {
        $poultryHealthRecord = PoultryHealthRecord::findOrFail($id);
        $poultryHealthRecord->update($request->all());
        return response()->json($poultryHealthRecord);
    }

    public function destroy($id)
    {
        $poultryHealthRecord = PoultryHealthRecord::findOrFail($id);
        $poultryHealthRecord->delete();
        return response()->json(null, 204);
    }
}