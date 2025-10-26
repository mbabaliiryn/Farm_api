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
        ]);

        DB::beginTransaction();
        try {
            // 1️⃣ Create User
            $user = User::create([
                'first_name' => $request->first_name,
                'last_name'  => $request->last_name,
                'email'      => $request->email,
                'password'   => Hash::make($request->password),
                'role'       => $request->role ?? 'worker',
                'status'     => 'active', // user is active by default
            ]);

            // 2️⃣ Create associated Employee
            // $employee = Employee::create([
            //     'first_name' => $request->first_name,
            //     'last_name'  => $request->last_name,
            //     'hire_date'  => now(), // default join date
            //     'role'       => $user->role,
            // ]);

            // 3️⃣ Create Staff with default inactive status
            

            Staff::create([
                'employee_id' => $user->id,
                'first_name' => $request->first_name,
                'last_name'  => $request->last_name,
                'status'      => 'inactive',
                'join_date'   => now(),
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
                'status'     => $user->status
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
