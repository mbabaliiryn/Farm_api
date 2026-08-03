<?php

namespace App\Http\Controllers\API\Core;

use App\Http\Controllers\Controller;
use App\Http\Resources\StaffResource;
use App\Models\Core\Business;
use App\Models\Core\Staff;
// use App\Models\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\Core\User;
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
            'first_name'  => 'required|string|max:255',
            'last_name'   => 'required|string|max:255',
            'email'       => 'required|email|unique:users,email',
            'password'    => 'required|string|min:8',
            'role'        => 'required|string|in:Manager,Supervisor,Worker',
            'join_date'   => 'required|date',
            'contact'     => 'nullable|string|max:255',
            'status'      => 'required|in:active,inactive,suspended',
            'position_id' => 'nullable|exists:staff_positions,id',
        ]);

        $authUser = Auth::user();

        DB::beginTransaction();
        try {
            // 1. Create User Account
            $user = User::create([
                'first_name'  => $request->first_name,
                'last_name'   => $request->last_name,
                'email'       => $request->email,
                'password'    => Hash::make($request->password),
                'role'        => strtolower($request->role),
                'status'      => $request->status,
                'business_id' => $authUser->business_id,
                'branch_id'   => $authUser->branch_id,
            ]);

            // 2. Assign Spatie Role
            $user->assignRole($request->role);

            // 3. Create Staff Record
            $staff = Staff::create([
                'user_id'     => $user->id,
                'employee_id' => $user->id, // legacy compat
                'first_name'  => $request->first_name,
                'last_name'   => $request->last_name,
                'role'        => strtolower($request->role),
                'join_date'   => $request->join_date,
                'contact'     => $request->contact,
                'status'      => $request->status,
                'position_id' => $request->position_id,
                'business_id' => $authUser->business_id,
                'branch_id'   => $authUser->branch_id,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Staff record and user account created successfully.',
                'data'    => $staff,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create staff', 'error' => $e->getMessage()], 500);
        }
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
