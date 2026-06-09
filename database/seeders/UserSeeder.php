<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create a branch if none exists
        $branch = \App\Models\Branch::firstOrCreate(
            ['code' => 'B01'],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Chi nhánh Quận 1',
                'phone' => '0281234567',
                'email' => 'branch.q1@fitx.vn',
                'address' => '123 Nguyễn Huệ, Quận 1, TP. HCM',
                'status' => 'active'
            ]
        );
        $branchId = $branch->id;

        // 2. Define list of users to create
        $users = [
            'super_admin' => [
                'name' => 'FitX Super Admin',
                'email' => 'admin@fitx.vn',
                'phone' => '0900000001',
                'role' => 'super_admin',
                'branch_id' => null,
            ],
            'manager' => [
                'name' => 'FitX Branch Manager',
                'email' => 'manager.q1@fitx.vn',
                'phone' => '0900000002',
                'role' => 'manager',
                'branch_id' => $branchId,
            ],
            'coach' => [
                'name' => 'FitX Head Coach',
                'email' => 'coach.q1@fitx.vn',
                'phone' => '0900000003',
                'role' => 'coach',
                'branch_id' => $branchId,
            ],
            'member' => [
                'name' => 'FitX VIP Member',
                'email' => 'member.q1@fitx.vn',
                'phone' => '0900000004',
                'role' => 'member',
                'branch_id' => $branchId,
            ],
        ];

        foreach ($users as $roleName => $data) {
            // Delete existing user if exists to allow re-seeding
            User::where('email', $data['email'])->forceDelete();

            /** @var User $user */
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make('password123'),
                'role' => $data['role'],
                'status' => 'active',
                'branch_id' => $data['branch_id'],
            ]);

            // Assign role using relationship
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $user->roles()->sync([$role->id]);
            }

            // Create CoachProfile if role is coach
            if ($data['role'] === 'coach') {
                \App\Models\CoachProfile::create([
                    'user_id' => $user->id,
                    'employee_code' => 'EMP001',
                    'specialties' => ['Yoga', 'Pilates', 'Cardio'],
                    'experience_years' => 5,
                    'certifications' => ['Certified Yoga Trainer Level 2', 'IFBB Trainer Certificate'],
                    'bio' => 'Huấn luyện viên trưởng giàu kinh nghiệm về Yoga và thể hình tại FitX.',
                    'avatar_url' => 'https://fitx.vn/images/coaches/emp001.png',
                    'rating' => 4.90,
                    'status' => 'active',
                ]);
            }
        }
    }
}
