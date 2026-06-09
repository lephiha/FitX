<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Branch;
use App\Models\User;
use App\Models\CoachProfile;
use App\Models\Member;
use App\Policies\BranchPolicy;
use App\Policies\UserPolicy;
use App\Policies\CoachPolicy;
use App\Policies\MemberPolicy;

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
    }
}
