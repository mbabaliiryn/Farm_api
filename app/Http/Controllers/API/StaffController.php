<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\StaffResource;
use App\Models\Business;
use App\Models\Staff;
// use App\Models\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class StaffController extends Controller
{
      public function index(Request $request)
    {
        $query = Staff::query();

        // Filter by business or branch (depending on logged in user)
        $user = Auth::user();
        if ($user->branch_id == 0) {
            $query->where('business_id', $user->business_id);
        } else {
            $query->where('branch_id', $user->branch_id);
        }

        $staff = $query->with(['employee', 'position', 'branch'])->orderByDesc('created_at')->paginate($request->input('per_page', 10));
        return response()->json($staff);
    }

    public function store(Request $request)
    {
        $request->validate([
            // 'employee_id' => 'required|exists:employees,id',
            'position_id' => 'nullable|exists:staff_positions,id',
            'join_date'   => 'required|date',
            'status'      => 'required|in:active,inactive,suspended',
        ]);

        $user = Auth::user();

        $staff = Staff::create([
            // 'employee_id' => $request->employee_id,
            'position_id' => $request->position_id,
            'join_date'   => $request->join_date,
            'status'      => $request->status,
            'business_id' => $user->business_id,
            'branch_id'   => $user->branch_id,
        ]);

        return response()->json([
            'message' => 'Staff record created successfully.',
            'data'    => $staff,
        ], 201);
    }

    public function show($id)
    {
        $staff = Staff::with(['employee', 'position', 'branch'])->findOrFail($id);
        return response()->json($staff);
    }

    public function update(Request $request, $id)
    {
        $staff = Staff::findOrFail($id);

        $request->validate([
            // 'employee_id' => 'sometimes|exists:employees,id',
            'position_id' => 'nullable|exists:staff_positions,id',
            'join_date'   => 'sometimes|date',
            'status'      => 'sometimes|in:active,inactive,suspended',
        ]);

        $staff->update($request->only(['staff_id', 'position_id', 'join_date', 'status']));

        return response()->json([
            'message' => 'Staff record updated successfully.',
            'data'    => $staff,
        ]);
    }

    public function destroy($id)
    {
        $staff = Staff::findOrFail($id);
        $staff->delete();

        return response()->json(['message' => 'Staff record deleted successfully.']);
    }

}
