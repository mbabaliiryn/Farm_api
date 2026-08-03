<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\Core\Business;
use App\Models\Core\Branch;
use App\Models\Core\User;
use App\Models\Core\Staff;
use App\Models\Core\BusinessEnterprise;

class SuperAdminController extends Controller
{
    public function showLoginForm()
    {
        return view('superadmin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            \Illuminate\Support\Facades\Log::info('Auth successful for: ' . $user->email . ' HasRole: ' . ($user->hasRole('Super Admin') ? 'yes' : 'no'));
            if ($user->hasRole('Super Admin')) {
                $request->session()->regenerate();
                return redirect()->intended('/superadmin/dashboard');
            }
            Auth::logout();
            return back()->withErrors(['email' => 'Unauthorized.']);
        }
        
        \Illuminate\Support\Facades\Log::info('Auth failed for credentials: ' . json_encode($credentials));

        return back()->withErrors(['email' => 'Invalid credentials.']);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/superadmin/login');
    }

    public function dashboard()
    {
        $businesses = Business::with('user')->orderByDesc('created_at')->get();
        return view('superadmin.dashboard', compact('businesses'));
    }

    public function showCreateBusinessForm()
    {
        return view('superadmin.create_business');
    }

    public function storeBusiness(Request $request)
    {
        $request->validate([
            'farm_name' => 'required|string|max:255',
            'admin_first_name' => 'required|string|max:255',
            'admin_last_name' => 'required|string|max:255',
            'admin_email' => 'required|email|unique:users,email',
            'admin_password' => 'required|string|min:8',
            'enterprises' => 'required|array',
            'enterprises.*' => 'string|in:livestock,poultry,crop'
        ]);

        DB::beginTransaction();
        try {
            // 1. Create Business
            $business = Business::create([
                'name' => $request->farm_name,
                'status' => 1
            ]);

            // 2. Create Main Branch
            $branch = Branch::create([
                'business_id' => $business->id,
                'name' => 'Main Branch',
                'status' => 1
            ]);

            // 3. Create Admin User
            $user = User::create([
                'first_name' => $request->admin_first_name,
                'last_name' => $request->admin_last_name,
                'email' => $request->admin_email,
                'password' => Hash::make($request->admin_password),
                'role' => 'admin',
                'status' => 'active',
                'business_id' => $business->id,
                'branch_id' => $branch->id,
            ]);

            // Assign Spatie Role
            $user->assignRole('Farm Owner');

            // Link ownership
            $business->update(['user_id' => $user->id]);

            // 4. Create Staff Record
            Staff::create([
                'user_id' => $user->id,
                'employee_id' => $user->id,
                'first_name' => $request->admin_first_name,
                'last_name' => $request->admin_last_name,
                'role' => 'admin',
                'status' => 'active',
                'join_date' => now(),
                'business_id' => $business->id,
                'branch_id' => $branch->id,
            ]);

            // 5. Create Business Enterprises
            foreach ($request->enterprises as $enterprise) {
                BusinessEnterprise::create([
                    'business_id' => $business->id,
                    'enterprise_type' => $enterprise,
                    'is_active' => true,
                ]);
            }

            DB::commit();

            return redirect('/superadmin/dashboard')->with('success', 'Farm Business and Admin created successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to create business: ' . $e->getMessage()])->withInput();
        }
    }
}
