<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $commonRequestPermissions = [
            'tickets-access',
            'tickets-create',
            'design-requests-create',
            'design-requests-read',
        ];

        $designRequestPermissions = [
            'design-requests-create',
            'design-requests-read',
            'design-requests-revise',
            'design-requests-approve',
        ];

        $reportPermissions = [];
        foreach (['helpdesk', 'inventory', 'maintenance'] as $report) {
            $reportPermissions[] = $report.'-reports-read';
            $reportPermissions[] = $report.'-reports-export';
        }

        $inventoryCoordinatorPermissions = [
            'assets-read',
            'assets-create',
            'assets-update',
            'assets-delete',
            'assets-print-label',
            'asset-masters-read',
            'asset-masters-manage',
        ];

        $inventoryOfficerPermissions = [
            'assets-read',
            'assets-update',
            'assets-print-label',
            'asset-masters-read',
            'asset-masters-manage',
        ];

        $rolePermissions = [
            'koordinator-sarpras' => [
                'users-access',
                'tickets-access',
                'tickets-create',
                'tickets-verify',
                'tickets-reject',
                'tickets-assign',
                'tickets-handle',
                ...$inventoryCoordinatorPermissions,
            ],
            'petugas-tik' => [
                'tickets-access',
                'tickets-create',
                'tickets-handle',
                ...$inventoryOfficerPermissions,
            ],
            'petugas-sarpras' => [
                'tickets-access',
                'tickets-create',
                'tickets-handle',
                ...$inventoryOfficerPermissions,
            ],
            'user' => [
                'tickets-access',
                'tickets-create',
                'assets-read',
                'asset-masters-read',
            ],
            'management' => [
                'tickets-access',
                'tickets-create',
                'assets-read',
                'asset-masters-read',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->givePermissionTo(array_merge(
                $permissions,
                $designRequestPermissions,
                in_array($roleName, ['management', 'koordinator-sarpras'], true) ? $reportPermissions : [],
                match ($roleName) {
                    'petugas-tik' => ['design-drafts-upload'],
                    'management' => ['design-reports-read', 'design-reports-export'],
                    default => [],
                },
            ));
            if (in_array($roleName, ['petugas-tik', 'petugas-sarpras'], true)) {
                $role->revokePermissionTo(['assets-create', 'assets-delete']);
            }
        }

        foreach (Role::where('name', '!=', 'super-admin')->get() as $role) {
            $role->givePermissionTo($commonRequestPermissions);
            $role->revokePermissionTo(['restores-access', 'restores-create']);
        }

        Role::firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ])->givePermissionTo(Permission::all());
    }
}
