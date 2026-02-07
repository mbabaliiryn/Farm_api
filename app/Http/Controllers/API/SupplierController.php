<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupplierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $branchId = $request->user()->branch_id;

        $query = Supplier::where('business_id', $businessId);

        if ($branchId) {
            $query->where(function($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                  ->orWhereNull('branch_id'); // Allow shared suppliers if branch_id is null
            });
        }

        return response()->json($query->latest()->get());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
        ]);

        $businessId = $request->user()->business_id;
        $branchId = $request->user()->branch_id;

        $supplier = Supplier::create(array_merge(
            $request->all(),
            ['business_id' => $businessId, 'branch_id' => $branchId]
        ));

        return response()->json($supplier, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $supplier = Supplier::where('id', $id)
            ->where('business_id', Auth::user()->business_id)
            ->firstOrFail();
            
        return response()->json($supplier);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $supplier = Supplier::where('id', $id)
            ->where('business_id', Auth::user()->business_id)
            ->firstOrFail();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email',
        ]);

        $supplier->update($request->all());

        return response()->json($supplier);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $supplier = Supplier::where('id', $id)
            ->where('business_id', Auth::user()->business_id)
            ->firstOrFail();

        $supplier->delete();

        return response()->json(['message' => 'Supplier deleted successfully']);
    }
}
