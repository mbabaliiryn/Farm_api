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
        // Get authenticated user
        $user = Auth::user();

        // Build base query
        $query = Staff::query();

        // Apply business or branch filter
        if ($user->branch_id == 0) {
            $query->where('business_id', $user->business_id);
        } else {
            $query->where('branch_id', $user->branch_id);
        }

        // Include relationships
        $query->with([
            'position',
            'branch',
            'business'
        ]);

        // Order and paginate results
        $staff = $query->orderByDesc('created_at')
            ->paginate($request->input('per_page', 100));

        return response()->json($staff);
    }


    public function store(Request $request)
    {
        $request->validate([
            // 'employee_id' => 'required|exists:employees,id',
            'first_name'  => 'required|string|max:255',
            'last_name'   => 'required|string|max:255',
            'role'        => 'nullable|string|max:100',
            'join_date'   => 'required|date',
            'contact'     => 'nullable|string|max:255',
            'status'      => 'required|in:active,inactive,suspended',
            'position_id' => 'nullable|exists:staff_positions,id',
        ]);

        $user = Auth::user();

        $staff = Staff::create([
            // 'employee_id' => $request->employee_id,
            'first_name'  => $request->first_name,
            'last_name'   => $request->last_name,
            'role'        => $request->role ?? 'worker',
            'join_date'   => $request->join_date,
            'contact'     => $request->contact,
            'status'      => $request->status,
            'position_id' => $request->position_id,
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
            'first_name'  => 'sometimes|string|max:255',
            'last_name'   => 'sometimes|string|max:255',
            'role'        => 'sometimes|string|max:100',
            'join_date'   => 'sometimes|date',
            'contact'     => 'sometimes|string|max:255|nullable',
            'status'      => 'sometimes|in:active,inactive,suspended',
            'position_id' => 'nullable|exists:staff_positions,id',
        ]);

        $staff->update($request->only([
            'first_name',
            'last_name',
            'role',
            'join_date',
            'contact',
            'status',
            'position_id',
        ]));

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
