<?php

namespace App\cms\role_permission\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    public function index()
    {
        return view('cms.role_permission.index', ['roles' => Role::with('permissions')->paginate(10), 'permissions' => $this->groupedPermissions()]);
    }

    public function create() { return view('cms.role_permission.form', ['role' => new Role(), 'permissions' => $this->groupedPermissions()]); }
    public function store(Request $request)
    {
        $request->validate(['name' => 'required|max:100', 'permissions' => 'array']);
        $role = Role::create(['name' => $request->name]);
        $role->syncPermissions($request->input('permissions', []));
        return redirect()->route('roles.index')->with('success','Role created.');
    }
    public function edit(Role $role) { return view('cms.role_permission.form', ['role' => $role, 'permissions' => $this->groupedPermissions()]); }
    public function update(Request $request, Role $role)
    {
        $request->validate(['name' => 'required|max:100', 'permissions' => 'array']);
        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->input('permissions', []));
        return redirect()->route('roles.index')->with('success','Role updated.');
    }
    private function groupedPermissions() { return Permission::orderBy('name')->get()->groupBy(fn ($p) => str($p->name)->before('.')->toString()); }
}