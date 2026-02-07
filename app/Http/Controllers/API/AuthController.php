<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Staff;
use App\Models\StaffPosition;
use App\Models\User;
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
    /**
     * Register a new user and get token
     *
     * Registers a user with first name, last name, email, password, role, and optional status.
     * Returns an authentication token upon successful registration.
     *
     * @bodyParam first_name string required The user's first name. Example: John
     * @bodyParam last_name string required The user's last name. Example: Doe
     * @bodyParam email string required The user's email address. Example: john@example.com
     * @bodyParam password string required The user's password (min 8 characters). Example: secret123
     * @bodyParam role string The user role. Must be one of: admin, manager, worker. Default: worker. Example: manager
     * @bodyParam status string The user account status. Must be one of: active, inactive, suspended. Default: active. Example: active
     *
     * @response 201 {
     *   "message": "User created successfully",
     *   "token": "1|abc123xyz456...",
     *   "user": {
     *     "id": 3,
     *     "first_name": "John",
     *     "last_name": "Doe",
     *     "email": "john@example.com",
     *     "role": "worker",
     *     "status": "inactive"
     *   }
     * }
     *
     * @response 422 {
     *   "message": "The given data was invalid.",
     *   "errors": {
     *     "email": ["The email has already been taken."]
     *   }
     * }
     */
    public function register(Request $request)
    {
        $request->validate([
            // User fields
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => 'required|string|email|unique:users',
            'password'   => 'required|string|min:8',
            'role'       => 'nullable|in:admin,manager,worker',
            // Farm/Business fields (Required for admin)
            'farm_name'  => 'required_if:role,admin|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            // 0️⃣ Create Business (Farm) if needed
            $businessId = null;
            
            // For now, if no farm_name is provided (e.g. invited user), we might need logic to join existing business
            // But for simple flow, we'll assume Admin registers causing Business creation
            
            if ($request->role === 'admin' || !$request->role) {
                $business = \App\Models\Business::create([
                    'name' => $request->farm_name ?? $request->first_name . "'s Farm",
                    'store' => true,
                    'status' => 1
                ]);
                $businessId = $business->id;
            } else {
                // If Manager/Worker, they should technically be invited or provide a business_id/code.
                // For this MVP step, if they provide a code, we'd use it. 
                // Currently defaults to creating a personal farm if not specified, 
                // OR we'd need an 'invitation_code' logic.
                // Let's keep it simple: EVERY registration creates a business for now unless handled otherwise.
                // But typically workers don't "register", they are "added".
                // If they *do* register, let's treat them as new farm owners if they want.
                 $business = \App\Models\Business::create([
                    'name' => $request->farm_name ?? $request->first_name . "'s Farm",
                    'store' => true,
                    'status' => 1
                ]);
                $businessId = $business->id;
            }

            // 0.5️⃣ Create Default Branch
            $branch = \App\Models\Branch::create([
                'business_id' => $businessId,
                'name' => 'Main Branch',
                'address' => 'Main Address',
                'status' => 1
            ]);
            $branchId = $branch->id;

            // 1️⃣ Create User
            $user = User::create([
                'first_name' => $request->first_name,
                'last_name'  => $request->last_name,
                'email'      => $request->email,
                'password'   => Hash::make($request->password),
                'role'       => $request->role ?? 'admin', // Default to admin if self-registering
                'status'     => 'active',
                'business_id' => $businessId,
                'branch_id' => $branchId
            ]);
            
            // Link user to business owner if admin
            if ($request->role === 'admin' || !$request->role) {
                 $business->update(['user_id' => $user->id]);
                 $branch->update(['user_id' => $user->id]);
            }

            // 2️⃣ Create associated Employee/Staff
            Staff::create([
                'employee_id' => $user->id,
                'first_name' => $request->first_name,
                'last_name'  => $request->last_name,
                'status'      => 'active',
                'join_date'   => now(),
                'business_id' => $businessId,
                'branch_id' => $branchId
            ]);

            // 3️⃣ Create Default Location (Main Farm)
            \App\Models\Location::create([
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'name' => 'Main Farm',
                'type' => 'pasture',
                'status' => 'active'
            ]);

            // 4️⃣ Generate API token
            $token = $user->createToken('api-token')->plainTextToken;

            DB::commit();

            return response()->json([
                'user' => [
                    'id'         => $user->id,
                    'first_name' => $user->first_name,
                    'last_name'  => $user->last_name,
                    'email'      => $user->email,
                    'role'       => $user->role,
                    'status'     => $user->status,
                    'business_id' => $user->business_id,
                    'branch_id'   => $user->branch_id,
                    'farm_name'  => $business->name,
                    'branch_name' => $branch->name
                ],
                'token' => $token,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Registration failed', 'message' => $e->getMessage()], 500);
        }
    }



    /**
     * Login and get token
     *
     * Authenticates a user and returns a new API token.
     *
     * @bodyParam email string required The user's email address. Example: john@example.com
     * @bodyParam password string required The user's password. Example: secret123
     *
     * @response 200 {
     *   "token": "1|abc123xyz456...",
     *   "user": {
     *     "id": 1,
     *     "first_name": "John",
     *     "last_name": "Doe",
     *     "email": "john@example.com",
     *     "role": "worker",
     *     "status": "active"
     *   }
     * }
     *
     * @response 422 {
     *   "message": "Invalid credentials"
     * }
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials'],
            ]);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                'id'         => $user->id,
                'first_name' => $user->first_name,
                'last_name'  => $user->last_name,
                'email'      => $user->email,
                'role'       => $user->role,
                'status'     => $user->status,
                'business_id' => $user->business_id,
                'branch_id'   => $user->branch_id,
                // 'branch_name' => $user->branch->name ??  null // Avoid N+1 or null error if not eager loaded, but safely:
                'branch_name' => $user->branch ? $user->branch->name : null,
                'farm_name'   => $user->business ? $user->business->name : null, 
            ],
        ]);
    }

    /**
     * Logout user
     *
     * Revokes the current access token.
     *
     * @authenticated
     *
     * @response 200 {
     *   "message": "Logged out successfully"
     * }
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }
}
