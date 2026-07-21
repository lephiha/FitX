<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\MembershipPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MembershipPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branches = Branch::all();

        if ($branches->isEmpty()) {
            // Create a default branch if none exists
            $branch = Branch::create([
                'id' => (string) Str::uuid(),
                'code' => 'B01',
                'name' => 'Chi nhánh Quận 1',
                'phone' => '0281234567',
                'email' => 'branch.q1@fitx.vn',
                'address' => '123 Nguyễn Huệ, Quận 1, TP. HCM',
                'status' => 'active'
            ]);
            $branches = collect([$branch]);
        }

        foreach ($branches as $branch) {
            // Delete existing plans for the branch to prevent duplicates on re-seed
            MembershipPlan::where('branch_id', $branch->id)->forceDelete();

            $plans = [
                [
                    'name' => 'Basic Monthly Plan',
                    'description' => 'Unlimited access to branch facilities for 1 month.',
                    'duration_months' => 1,
                    'sessions_count' => 0, // unlimited
                    'price' => 29.99,
                    'status' => 'active',
                ],
                [
                    'name' => 'Standard 6-Month Plan',
                    'description' => 'Unlimited access to branch facilities for 6 months. Best value.',
                    'duration_months' => 6,
                    'sessions_count' => 0, // unlimited
                    'price' => 149.99,
                    'status' => 'active',
                ],
                [
                    'name' => 'Premium 12-Month Plan (Coached)',
                    'description' => '12 months access with 100 personal coach training sessions.',
                    'duration_months' => 12,
                    'sessions_count' => 100,
                    'price' => 299.99,
                    'status' => 'active',
                ]
            ];

            foreach ($plans as $planData) {
                MembershipPlan::create(array_merge($planData, [
                    'id' => (string) Str::uuid(),
                    'branch_id' => $branch->id,
                ]));
            }
        }
    }
}
