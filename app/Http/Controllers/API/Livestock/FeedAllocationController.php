<?php

namespace App\Http\Controllers;

use App\Models\Livestock\FeedAllocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;


class FeedAllocationController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index() {
        $user = Auth::user();
        $allocations = FeedAllocation::where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->get();
        return response()->json($allocations);
    }

    public function store(Request $request) {
        $request->validate([
            'animal_id' => 'required|exists:livestocks,id',
            'feed_id' => 'required|exists:feed_inventory,id',
            'quantity' => 'required|numeric',
            'date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $user = Auth::user();
        $allocation = FeedAllocation::create([
            'user_id' => $user->id,
            'branch_id' => $user->branch_id,
            'business_id' => $user->business_id,
            'animal_id' => $request->animal_id,
            'feed_id' => $request->feed_id,
            'quantity' => $request->quantity,
            'date' => $request->date,
            'notes' => $request->notes
        ]);

        return response()->json($allocation, 201);
    }

    public function show($id) {
        $user = Auth::user();
        $allocation = FeedAllocation::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        return response()->json($allocation);
    }

    public function update(Request $request, $id) {
        $user = Auth::user();
        $allocation = FeedAllocation::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $allocation->update($request->only('animal_id','feed_id','quantity','date','notes'));
        return response()->json($allocation);
    }

    public function destroy($id) {
        $user = Auth::user();
        $allocation = FeedAllocation::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        $allocation->delete();
        return response()->json(['message'=>'Allocation deleted']);
    }
}