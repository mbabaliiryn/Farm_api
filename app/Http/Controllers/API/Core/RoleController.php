<?php

namespace App\Http\Controllers;

use App\Models\Core\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;


class RoleController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index() {
        return response()->json(Role::all());
    }

    public function store(Request $request) {
        $request->validate([
            'name' => 'required|string|unique:roles,name',
            'permissions' => 'nullable|array'
        ]);

        $role = Role::create([
            'name' => $request->name,
            'permissions' => $request->permissions
        ]);

        return response()->json($role, 201);
    }

    public function show($id) {
        return response()->json(Role::findOrFail($id));
    }

    public function update(Request $request, $id) {
        $role = Role::findOrFail($id);
        $role->update($request->only('name','permissions'));
        return response()->json($role);
    }

    public function destroy($id) {
        $role = Role::findOrFail($id);
        $role->delete();
        return response()->json(['message'=>'Role deleted']);
    }
}