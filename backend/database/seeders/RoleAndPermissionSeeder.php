<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Database\Seeder;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Define list of permissions
        $permissions = [
            // User management
            'view_users' => ['display_name' => 'View Users', 'description' => 'Can view list of users'],
            'create_users' => ['display_name' => 'Create Users', 'description' => 'Can create new users'],
            'edit_users' => ['display_name' => 'Edit Users', 'description' => 'Can edit existing users'],
            'delete_users' => ['display_name' => 'Delete Users', 'description' => 'Can soft-delete users'],

            // Gym and Branch operations
            'manage_branches' => ['display_name' => 'Manage Branches', 'description' => 'Can manage branches (Super admin only)'],
            'manage_packages' => ['display_name' => 'Manage Packages', 'description' => 'Can manage membership packages'],
            'manage_coaches' => ['display_name' => 'Manage Coaches', 'description' => 'Can manage coaches'],
            'manage_members' => ['display_name' => 'Manage Members', 'description' => 'Can manage members'],

            // Bookings & Attendance
            'view_bookings' => ['display_name' => 'View Bookings', 'description' => 'Can view bookings'],
            'create_bookings' => ['display_name' => 'Create Bookings', 'description' => 'Can book training sessions'],
            'manage_bookings' => ['display_name' => 'Manage Bookings', 'description' => 'Can manage and reschedule bookings'],
            'mark_attendance' => ['display_name' => 'Mark Attendance', 'description' => 'Can mark class check-ins or PT attendance'],

            // Body Index & Progress
            'view_progress' => ['display_name' => 'View Progress', 'description' => 'Can view body measurement progress'],
            'record_progress' => ['display_name' => 'Record Progress', 'description' => 'Can record body measurements and Inbody progress'],
        ];

        $permissionModels = [];
        foreach ($permissions as $name => $meta) {
            $permissionModels[$name] = Permission::updateOrCreate(
                ['name' => $name],
                [
                    'display_name' => $meta['display_name'],
                    'description' => $meta['description'],
                ]
            );
        }

        // 2. Define list of roles and assign permissions
        $roles = [
            'super_admin' => [
                'display_name' => 'Super Administrator',
                'description' => 'Full access to all system operations',
                'permissions' => array_keys($permissions), // All permissions
            ],
            'manager' => [
                'display_name' => 'Branch Manager',
                'description' => 'Manager of a specific gym branch',
                'permissions' => [
                    'view_users', 'create_users', 'edit_users', 'delete_users',
                    'manage_packages', 'manage_coaches', 'manage_members',
                    'view_bookings', 'manage_bookings', 'mark_attendance',
                    'view_progress', 'record_progress'
                ],
            ],
            'coach' => [
                'display_name' => 'Personal Trainer / Coach',
                'description' => 'Gym trainer or coach',
                'permissions' => [
                    'view_bookings', 'mark_attendance', 'view_progress', 'record_progress'
                ],
            ],
            'member' => [
                'display_name' => 'Gym Member / Client',
                'description' => 'Active gym member',
                'permissions' => [
                    'view_bookings', 'create_bookings', 'view_progress'
                ],
            ],
        ];

        foreach ($roles as $name => $meta) {
            /** @var Role $role */
            $role = Role::updateOrCreate(
                ['name' => $name],
                [
                    'display_name' => $meta['display_name'],
                    'description' => $meta['description'],
                ]
            );

            // Sync permissions for this role
            $permissionIds = [];
            foreach ($meta['permissions'] as $pName) {
                $permissionIds[] = $permissionModels[$pName]->id;
            }
            $role->permissions()->sync($permissionIds);
        }
    }
}
