<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index()
    {
        $data['roles'] = Role::withCount('permissions')->orderBy('id', 'DESC')->get();
        return view('Role.view', $data);
    }

    public function add(Request $request)
    {
        if (!$_POST) {
            $data['permissions'] = $this->getVisiblePermissions();
            return view('Role.add', $data);
        }

        if ($request->filled('name')) {
            $trashedRole = Role::onlyTrashed()->where('name', trim((string)$request->input('name')))->first();
            if ($trashedRole) {
                $suffix = '_d' . $trashedRole->id;
                $maxLen = 125 - strlen($suffix);
                $trashedRole->name = substr($trashedRole->name, 0, $maxLen) . $suffix;
                $trashedRole->saveQuietly();
            }
        }

        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9 _-]+$/', Rule::unique('roles', 'name')->withoutTrashed()],
                'permissions' => ['nullable', 'array'],
                'permissions.*' => ['integer', 'exists:permissions,id'],
            ],
            [
                'name.regex' => 'Role name is an invalid format',
                'name.unique' => 'Role name already exists',
            ]
        );

        $role = Role::create(['name' => $validated['name'], 'guard_name' => 'web']);
        $permissionIds = $validated['permissions'] ?? [];
        $role->syncPermissions(Permission::whereIn('id', $permissionIds)->get());

        session()->flash('success', 'Role added successfully');
        return redirect('admin/roles_with_filter');
    }

    public function update(Request $request, $id)
    {
        $role = Role::find($id);
        if (!$role) {
            return view('errors.404');
        }

        if (!$_POST) {
            $data['role'] = $role->load('permissions');
            $data['permissions'] = $this->getVisiblePermissions();
            $data['selectedPermissionIds'] = $role->permissions->pluck('id')->all();
            return view('Role.edit', $data);
        }

        if ($request->filled('name')) {
            $trashedRole = Role::onlyTrashed()->where('name', trim((string)$request->input('name')))->where('id', '!=', $role->id)->first();
            if ($trashedRole) {
                $suffix = '_d' . $trashedRole->id;
                $maxLen = 125 - strlen($suffix);
                $trashedRole->name = substr($trashedRole->name, 0, $maxLen) . $suffix;
                $trashedRole->saveQuietly();
            }
        }

        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9 _-]+$/', Rule::unique('roles', 'name')->ignore($role->id)->withoutTrashed()],
                'permissions' => ['nullable', 'array'],
                'permissions.*' => ['integer', 'exists:permissions,id'],
            ],
            [
                'name.regex' => 'Role name is an invalid format',
                'name.unique' => 'Role name already exists',
            ]
        );

        $role->name = $validated['name'];
        $role->save();

        $permissionIds = $validated['permissions'] ?? [];
        $role->syncPermissions(Permission::whereIn('id', $permissionIds)->get());

        session()->flash('success', 'Role updated successfully');
        return redirect('admin/roles_with_filter');
    }

    public function delete(Request $request, $id)
    {
        $role = Role::find($id);
        if (!$role) {
            return view('errors.404');
        }

        if (strtolower($role->name) === 'super admin' || strtolower($role->name) === 'super-admin') {
            session()->flash('danger', 'Super Admin role cannot be deleted');
            return redirect('admin/roles_with_filter');
        }

        $role->delete();
        session()->flash('danger', 'Role deleted successfully');
        return redirect('admin/roles_with_filter');
    }

    /**
     * Return permissions visible in Role Add/Edit UI (hiding legacy EzeCRM modules in Bank Loan CRM mode).
     */
    private function getVisiblePermissions()
    {
        $query = Permission::orderBy('name');

        if (config('app.bank_loan_crm', true)) {
            $hiddenPrefixes = [
                'coordinations.',
                'demo-processes.',
                'demo-process-settings.',
                'sale-closed.',
                'credit-requests.',
                'credit-request-settings.',
                'payments.',
                'payment-settings.',
                'proposals.',
                'proposal-settings.',
                'templates.',
                'pending-works.',
                'daily-learnings.',
                'extra-works.',
                'commitments.',
            ];

            $query->where(function ($q) use ($hiddenPrefixes) {
                foreach ($hiddenPrefixes as $prefix) {
                    $q->where('name', 'not like', $prefix . '%');
                }
            });
        }

        return $query->get();
    }
}
