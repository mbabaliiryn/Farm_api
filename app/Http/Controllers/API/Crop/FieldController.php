<?php

namespace App\Http\Controllers\API\Crop;

use App\Http\Controllers\Controller;
use App\Models\Crop\Field;
use Illuminate\Http\Request;

class FieldController extends Controller
{
    public function index(Request $request)
    {
        $query = Field::query();
        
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
        
        $field = Field::create($request->all());
        
        return response()->json($field, 201);
    }

    public function show($id)
    {
        $field = Field::findOrFail($id);
        return response()->json($field);
    }

    public function update(Request $request, $id)
    {
        $field = Field::findOrFail($id);
        $field->update($request->all());
        return response()->json($field);
    }

    public function destroy($id)
    {
        $field = Field::findOrFail($id);
        $field->delete();
        return response()->json(null, 204);
    }
}