<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Roles are shared by every company; what a person sees is still limited to their companies and branch. */
class RoleController extends Controller
{
    public function index()
    {
        return view('admin.roles.index', ['roles' => Role::withCount('users')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.roles.form', ['role' => new Role(['permissions' => []])]);
    }

    public function store(Request $request)
    {
        $role = Role::create($this->validated($request));

        return redirect()->route('admin.roles.edit', $role)->with('success', $role->name.' added.');
    }

    public function edit(Role $role)
    {
        return view('admin.roles.form', compact('role'));
    }

    public function update(Request $request, Role $role)
    {
        $role->update($this->validated($request, $role));

        return redirect()->route('admin.roles.index')->with('success', $role->name.' saved.');
    }

    public function destroy(Role $role)
    {
        if ($role->users()->exists()) {
            return back()->with('error', 'Move the people in this role to another role first.');
        }
        $role->delete();

        return back()->with('success', 'Role deleted.');
    }

    protected function validated(Request $request, ?Role $role = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('roles')->ignore($role)],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['string', Rule::in(array_keys(config('permissions.actions')))],
        ]);

        return [
            'name' => clean_dashes($data['name']),
            'description' => isset($data['description']) ? clean_dashes($data['description']) : null,
            'permissions' => Role::cleanPermissions($data['permissions'] ?? []),
        ];
    }
}
