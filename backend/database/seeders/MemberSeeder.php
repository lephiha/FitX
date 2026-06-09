<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Get seeded Branch and Coach
        $branch = Branch::where('code', 'B01')->first();
        $branchId = $branch ? $branch->id : (string) Str::uuid();

        $coach = User::where('email', 'coach.q1@fitx.vn')->first();
        $coachId = $coach ? $coach->id : null;

        // Clean existing members to allow re-seeding
        Member::withTrashed()->forceDelete();

        // 2. Seed active members
        Member::create([
            'id' => (string) Str::uuid(),
            'member_code' => 'MEM001',
            'full_name' => 'Nguyen VIP Member',
            'phone' => '0911222333',
            'email' => 'vip.member@fitx.vn',
            'gender' => 'male',
            'date_of_birth' => '1995-05-15',
            'address' => '456 Le Loi, District 1, HCMC',
            'emergency_contact_name' => 'Nguyen Emergency Dad',
            'emergency_contact_phone' => '0911999999',
            'avatar_url' => 'https://fitx.vn/images/members/mem001.png',
            'status' => 'active',
            'branch_id' => $branchId,
            'assigned_coach_id' => $coachId,
            'notes' => 'Requires lower back caution during workout.',
        ]);

        Member::create([
            'id' => (string) Str::uuid(),
            'member_code' => 'MEM002',
            'full_name' => 'Tran Regular Member',
            'phone' => '0922333444',
            'email' => 'regular.member@fitx.vn',
            'gender' => 'female',
            'date_of_birth' => '1998-08-20',
            'address' => '789 Nguyen Trai, District 5, HCMC',
            'emergency_contact_name' => 'Tran Emergency Mom',
            'emergency_contact_phone' => '0922999999',
            'avatar_url' => null,
            'status' => 'active',
            'branch_id' => $branchId,
            'assigned_coach_id' => null, // No coach assigned
            'notes' => null,
        ]);

        // 3. Seed a soft deleted member
        $deletedMember = Member::create([
            'id' => (string) Str::uuid(),
            'member_code' => 'MEM003_DEL',
            'full_name' => 'Deleted Old Member',
            'phone' => '0933444555',
            'email' => 'deleted.member@fitx.vn',
            'gender' => 'other',
            'date_of_birth' => '1990-10-10',
            'address' => '101 Old Street, District 3, HCMC',
            'emergency_contact_name' => 'Friend',
            'emergency_contact_phone' => '0933999999',
            'avatar_url' => null,
            'status' => 'inactive',
            'branch_id' => $branchId,
            'assigned_coach_id' => null,
            'notes' => 'Voluntarily requested account removal.',
        ]);
        $deletedMember->delete(); // Soft delete it
    }
}
