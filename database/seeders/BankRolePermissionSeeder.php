<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class BankRolePermissionSeeder extends Seeder
{
    /**
     * Additive Bank CRM role & permission seeder.
     * Never deletes existing roles, never overwrites existing role permissions,
     * and never modifies existing user-role assignments.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $rolePermissions = [
            'Bank Admin' => Permission::pluck('name')->all(),

            'Bank Manager' => [
                'dashboard.view',
                'profile.view',
                'profile.password',
                'branches.view',
                'branches.create',
                'branches.edit',
                'teams.view',
                'teams.create',
                'teams.edit',
                'staff.view',
                'staff.create',
                'staff.edit',
                'customers.view',
                'customers.create',
                'customers.edit',
                'leads.view',
                'leads.create',
                'leads.edit',
                'lead-sources.view',
                'lead-stages.view',
                'lead-requirements.view',
                'lost-reasons.view',
                'lead-documents.view',
                'lead-documents.create',
                'lead-documents.edit',
                'followups.view',
                'followups.create',
                'followups.edit',
                'followups.reassign',
                'call-logs.view',
                'call-logs.create',
                'call-log-reports.view',
                'loan-reports.view',
                'daily-targets.view',
                'daily-targets.edit',
                'call-recordings.view',
                'call-recordings.create',
                'attendance.view',
                'attendance.create',
                'attendance-reports.view',
                'leaves.view',
                'leaves.create',
                'leaves.approve',
                'permissions.view',
                'permissions.approve',
                'salary.view',
                'daily-learnings.view',
                'daily-learnings.create',
            ],

            'Team Leader' => [
                'dashboard.view',
                'profile.view',
                'profile.password',
                'branches.view',
                'teams.view',
                'staff.view',
                'customers.view',
                'customers.create',
                'customers.edit',
                'leads.view',
                'leads.create',
                'leads.edit',
                'lead-sources.view',
                'lead-stages.view',
                'lead-requirements.view',
                'lost-reasons.view',
                'lead-documents.view',
                'lead-documents.create',
                'lead-documents.edit',
                'followups.view',
                'followups.create',
                'followups.edit',
                'followups.reassign',
                'call-logs.view',
                'call-logs.create',
                'call-log-reports.view',
                'loan-reports.view',
                'daily-targets.view',
                'daily-targets.edit',
                'call-recordings.view',
                'call-recordings.create',
                'attendance.view',
                'attendance.create',
                'attendance-reports.view',
                'leaves.view',
                'leaves.create',
                'leaves.approve',
                'daily-learnings.view',
                'daily-learnings.create',
            ],

            'Telecaller' => [
                'dashboard.view',
                'profile.view',
                'profile.password',
                'branches.view',
                'teams.view',
                'customers.view',
                'customers.create',
                'customers.edit',
                'leads.view',
                'leads.create',
                'leads.edit',
                'lead-documents.view',
                'lead-documents.create',
                'followups.view',
                'followups.create',
                'followups.edit',
                'call-logs.view',
                'call-logs.create',
                'loan-reports.view',
                'daily-targets.view',
                'call-recordings.view',
                'call-recordings.create',
                'attendance.view',
                'attendance.create',
                'leaves.view',
                'leaves.create',
                'salary.view',
                'daily-learnings.view',
                'daily-learnings.create',
            ],

            'HR' => [
                'dashboard.view',
                'profile.view',
                'profile.password',
                'branches.view',
                'teams.view',
                'staff.view',
                'staff.create',
                'staff.edit',
                'staff.leave',
                'attendance.view',
                'attendance.create',
                'attendance.edit',
                'attendance-reports.view',
                'leaves.view',
                'leaves.create',
                'leaves.approve',
                'permissions.view',
                'permissions.create',
                'permissions.approve',
                'salary.view',
                'salary.create',
                'salary.edit',
                'incentives.view',
                'incentives.create',
                'incentives.edit',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

            $validPermissions = Permission::whereIn('name', $permissions)->pluck('name')->all();
            if (!empty($validPermissions)) {
                // Additive only: preserves any existing permissions on pre-existing roles.
                $role->givePermissionTo($validPermissions);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
