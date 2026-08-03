<?php

namespace App\Http\Controllers\API\Crop;

use App\Http\Controllers\Controller;
use App\Models\Crop\FieldInput;
use Illuminate\Http\Request;

class FieldInputController extends Controller
{
    public function index(Request $request)
    {
        $query = FieldInput::query();
        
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
        
        $fieldInput = FieldInput::create($request->all());
        
        return response()->json($fieldInput, 201);
    }

    public function show($id)
    {
        $fieldInput = FieldInput::findOrFail($id);
        return response()->json($fieldInput);
    }

    public function update(Request $request, $id)
    {
        $fieldInput = FieldInput::findOrFail($id);
        $fieldInput->update($request->all());
        return response()->json($fieldInput);
    }

    public function destroy($id)
    {
        $fieldInput = FieldInput::findOrFail($id);
        $fieldInput->delete();
        return response()->json(null, 204);
    }
}