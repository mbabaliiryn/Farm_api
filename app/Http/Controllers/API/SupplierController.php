<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;


class SupplierController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index() {
        $user = Auth::user();
        $suppliers = Supplier::where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->get();
        return response()->json($suppliers);
    }

    public function store(Request $request) {
        $request->validate([
            'name'=>'required|string',
            'contact'=>'nullable|string',
            'email'=>'nullable|email',
            'address'=>'nullable|string',
            'rating'=>'nullable|integer|min:0|max:5'
        ]);
        $user = Auth::user();
        $supplier = Supplier::create([
            'user_id'=>$user->id,
            'branch_id'=>$user->branch_id,
            'business_id'=>$user->business_id,
            'name'=>$request->name,
            'contact'=>$request->contact,
            'email'=>$request->email,
            'address'=>$request->address,
            'rating'=>$request->rating
        ]);
        return response()->json($supplier,201);
    }

    public function show($id) {
        $user = Auth::user();
        $supplier = Supplier::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();
        return response()->json($supplier);
    }

    public function update(Request $request, $id) {
        $user = Auth::user();
        $supplier = Supplier::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $supplier->update($request->only('name','contact','email','address','rating'));
        return response()->json($supplier);
    }

    public function destroy($id) {
        $user = Auth::user();
        $supplier = Supplier::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $supplier->delete();
        return response()->json(['message'=>'Supplier deleted']);
    }
}