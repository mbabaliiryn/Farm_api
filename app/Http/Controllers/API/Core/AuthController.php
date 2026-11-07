<?php

namespace App\Http\Controllers\API\Core;

use App\Http\Controllers\Controller;
use App\Models\Core\Employee;
use App\Models\Core\Staff;
use App\Models\Core\StaffPosition;
use App\Models\Core\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * @group Authentication
 *
 * APIs for user authentication and authorization.
 */
class AuthController extends Controller
{
   // Registration method
    public function register(Request $request)
{
    $request->validate([
        'first_name' => 'required|string|max:255',
        'last_name'  => 'required|string|max:255',
        'email'      => 'required|email|unique:users,email',
        'password'   => 'required|string|min:8',
        'role'       => 'required|in:admin,manager,staff',

        // Required only if admin creating new farm
        'farm_name'  => 'required_if:role,admin|string|max:255',

        // Required for manager/staff
        'business_id' => 'required_unless:role,admin|exists:businesses,id',
        'branch_id'   => 'required_unless:role,admin|exists:branches,id',
        
        // Enterprises
        'enterprises' => 'nullable|array',
        'enterprises.*' => 'string|in:livestock,poultry,crop',
    ]);

    DB::beginTransaction();

    try {

        // 1️⃣ If Admin → Create Business + Branch
        if ($request->role === 'admin') {

            $business = \App\Models\Core\Business::create([
                'name'   => $request->farm_name,
                'status' => 1
            ]);

            $branch = \App\Models\Core\Branch::create([
                'business_id' => $business->id,
                'name'        => 'Main Branch',
                'status'      => 1
            ]);

            $businessId = $business->id;
            $branchId   = $branch->id;
            
            if ($request->has('enterprises')) {
                foreach ($request->enterprises as $enterprise) {
                    \App\Models\Core\BusinessEnterprise::create([
                        'business_id' => $businessId,
                        'enterprise_type' => $enterprise,
                        'is_active' => true,
                    ]);
                }
            }

        } else {
            // 2️⃣ Manager / Staff joining existing business
            $businessId = $request->business_id;
            $branchId   = $request->branch_id;
        }

        // 3️⃣ Create User
        $user = User::create([
            'first_name'  => $request->first_name,
            'last_name'   => $request->last_name,
            'email'       => $request->email,
            'password'    => Hash::make($request->password),
            'role'        => $request->role,
            'status'      => 'active',
            'business_id' => $businessId,
            'branch_id'   => $branchId,
        ]);

        // Assign Spatie Role
        $roleName = match($request->role) {
            'admin' => 'Farm Owner',
            'manager' => 'Manager',
            'supervisor' => 'Supervisor',
            'worker' => 'Worker',
            default => 'Worker',
        };
        $user->assignRole($roleName);

        // 4️⃣ If admin → link ownership
        if ($request->role === 'admin') {
            $business->update(['user_id' => $user->id]);
        }

        // 5️⃣ Create Staff record
        Staff::create([
            'user_id'     => $user->id,
            'employee_id' => $user->id,
            'first_name'  => $request->first_name,
            'last_name'   => $request->last_name,
            'status'      => 'active',
            'join_date'   => now(),
            'business_id' => $businessId,
            'branch_id'   => $branchId,
        ]);

        // 6️⃣ Generate Token
        $token = $user->createToken('api-token')->plainTextToken;

        DB::commit();

        return response()->json([
            'message' => 'User registered successfully',
            'token' => $token,
        'user' => [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'business_id' => $user->business_id,
            'branch_id' => $user->branch_id,
            'farm_name' => optional($user->business)->name,
            'branch_name' => optional($user->branch)->name,
            'active_enterprises' => optional($user->business)->active_enterprises ?? [],
            'roles' => $user->roles->pluck('name')->values(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            ]
        ], 201);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Registration failed',
            'error'   => $e->getMessage()
        ], 500);
    }
}


    // Login method
   public function login(Request $request)
{
    $request->validate([
        'email'    => 'required|email',
        'password' => 'required',
    ]);

    $user = User::with(['branch', 'business.enterprises'])
                ->where('email', $request->email)
                ->first();

    if (!$user || !Hash::check($request->password, $user->password)) {
        throw ValidationException::withMessages([
            'email' => ['Invalid credentials'],
        ]);
    }

    if ($user->status !== 'active') {
        return response()->json([
            'message' => 'Account is inactive. Contact administrator.'
        ], 403);
    }

    // Optional: Delete old tokens (single device login)
    $user->tokens()->delete();

    $token = $user->createToken('api-token')->plainTextToken;

    return response()->json([
        'token' => $token,
        'user'  => [
            'id'          => $user->id,
            'first_name'  => $user->first_name,
            'last_name'   => $user->last_name,
            'email'       => $user->email,
            'role'        => $user->role,
            'status'      => $user->status,
            'business_id' => $user->business_id,
            'branch_id'   => $user->branch_id,
            'farm_name'   => optional($user->business)->name,
            'branch_name' => optional($user->branch)->name,
            'active_enterprises' => optional($user->business)->active_enterprises ?? [],
            'roles'       => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ]
    ]);
}

//logout
public function logout(Request $request)
{
    $request->user()->tokens()->delete();

    return response()->json([
        'message' => 'Logged out successfully',
    ]);
}
}
