<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;


class InventoryController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $user = Auth::user();
        $items = Inventory::where('branch_id', $user->branch_id)
            ->where('business_id', $user->business_id)
            ->get();
        return response()->json($items);
    }

    public function store(Request $request)
    {
        $request->validate([
            'item_name'=>'required|string',
            'category'=>'nullable|string',
            'quantity'=>'required|numeric',
            'unit'=>'required|string',
            'min_stock_alert'=>'nullable|numeric',
            'supplier_id'=>'required|exists:suppliers,id',
            'expiry_date'=>'nullable|date'
        ]);

        $user = Auth::user();
        $item = Inventory::create([
            'user_id'=>$user->id,
            'branch_id'=>$user->branch_id,
            'business_id'=>$user->business_id,
            'item_name'=>$request->item_name,
            'category'=>$request->category,
            'quantity'=>$request->quantity,
            'unit'=>$request->unit,
            'min_stock_alert'=>$request->min_stock_alert,
            'supplier_id'=>$request->supplier_id,
            'expiry_date'=>$request->expiry_date
        ]);

        return response()->json($item, 201);
    }

    public function show($id)
    {
        $user = Auth::user();
        $item = Inventory::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        return response()->json($item);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $item = Inventory::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $item->update($request->only([
            'item_name','category','quantity','unit','min_stock_alert','supplier_id','expiry_date'
        ]));

        return response()->json($item);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $item = Inventory::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        $item->delete();
        return response()->json(['message'=>'Inventory item deleted']);
    }
}