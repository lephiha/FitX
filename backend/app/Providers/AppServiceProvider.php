<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Branch;
use App\Models\User;
use App\Models\CoachProfile;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Membership;
use App\Models\MemberCheckin;
use App\Models\Booking;
use App\Policies\BranchPolicy;
use App\Policies\UserPolicy;
use App\Policies\CoachPolicy;
use App\Policies\MemberPolicy;
use App\Policies\MembershipPlanPolicy;
use App\Policies\MembershipPolicy;
use App\Policies\MemberCheckinPolicy;
use App\Policies\BookingPolicy;
use App\Policies\DashboardPolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Branch::class, BranchPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(CoachProfile::class, CoachPolicy::class);
        Gate::policy(Member::class, MemberPolicy::class);
        Gate::policy(MembershipPlan::class, MembershipPlanPolicy::class);
        Gate::policy(Membership::class, MembershipPolicy::class);
        Gate::policy(MemberCheckin::class, MemberCheckinPolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);

        Gate::define('viewStats', [DashboardPolicy::class, 'viewStats']);
    }
}
