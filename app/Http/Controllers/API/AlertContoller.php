<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;

class AlertController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index($onlyPending=false)
    {
        $user = Auth::user();
        $query = Alert::where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id);

        if($onlyPending) {
            $query->where('status','pending');
        }

        $alerts = $query->get();
        return response()->json($alerts);
    }

    public function store(Request $request)
    {
        $request->validate([
            'type'=>'required|string',
            'target_id'=>'nullable|integer',
            'message'=>'required|string',
            'status'=>'nullable|string',
            'triggered_at'=>'nullable|date'
        ]);

        $user = Auth::user();
        $alert = Alert::create([
            'user_id'=>$user->id,
            'branch_id'=>$user->branch_id,
            'business_id'=>$user->business_id,
            'type'=>$request->type,
            'target_id'=>$request->target_id,
            'message'=>$request->message,
            'status'=>$request->status ?? 'pending',
            'triggered_at'=>$request->triggered_at
        ]);

        return response()->json($alert,201);
    }

    public function show($id)
    {
        $user = Auth::user();
        $alert = Alert::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        return response()->json($alert);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $alert = Alert::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $alert->update($request->only(['type','target_id','message','status','triggered_at']));
        return response()->json($alert);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $alert = Alert::where('id',$id)
            ->where('branch_id',$user->branch_id)
            ->where('business_id',$user->business_id)
            ->firstOrFail();

        $alert->delete();
        return response()->json(['message'=>'Alert deleted']);
    }
}