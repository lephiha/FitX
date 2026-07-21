<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\MembershipRepositoryInterface;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Member;
use App\Models\PackagePause;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class MembershipService extends BaseService
{
    public function __construct(protected MembershipRepositoryInterface $membershipRepository)
    {
    }

    /**
     * Get paginated memberships.
     */
    public function getMemberships(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        ?string $memberId = null,
        ?string $coachId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->membershipRepository->getMemberships($search, $status, $branchId, $memberId, $coachId, $sortBy, $sortOrder, $perPage);
    }

    /**
     * Find by ID.
     */
    public function getMembershipById(string $id): Membership
    {
        /** @var Membership */
        return $this->membershipRepository->findOrFail($id);
    }

    /**
     * Create new membership.
     */
    public function createMembership(array $data): Membership
    {
        return $this->transaction(function () use ($data) {
            $plan = MembershipPlan::findOrFail($data['package_id']);
            $member = Member::findOrFail($data['member_id']);

            // Verify manager branch isolation: managers can only register memberships for members of their branch
            $currentUser = auth('api')->user();
            if ($currentUser && $currentUser->role === 'manager') {
                if ($member->branch_id !== $currentUser->branch_id) {
                    throw ValidationException::withMessages([
                        'member_id' => ['Forbidden. Member is from another branch.'],
                    ]);
                }
            }

            $startDate = Carbon::parse($data['start_date'] ?? now());
            $endDate = $startDate->copy()->addMonths((int)$plan->duration_months);

            $membershipData = [
                'contract_number' => 'MC-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
                'member_id' => $member->id,
                'package_id' => $plan->id,
                'coach_id' => $data['coach_id'] ?? null,
                'price_paid' => $data['price_paid'] ?? $plan->price,
                'remaining_sessions' => $plan->sessions_count,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => 'active',
                'payment_status' => $data['payment_status'] ?? 'pending',
                'notes' => $data['notes'] ?? null,
            ];

            /** @var Membership */
            return $this->membershipRepository->create($membershipData);
        });
    }

    /**
     * Renew membership consecutively.
     */
    public function renewMembership(string $id, array $data): Membership
    {
        return $this->transaction(function () use ($id, $data) {
            $existing = $this->getMembershipById($id);
            $plan = MembershipPlan::findOrFail($data['package_id'] ?? $existing->package_id);

            // Determine start date: if existing is active and has end_date in future, consecutive start
            $lastEndDate = Carbon::parse($existing->end_date);
            $today = Carbon::today();
            
            if ($existing->status === 'active' && $lastEndDate->isAfter($today)) {
                $startDate = $lastEndDate->copy()->addDay();
            } else {
                $startDate = $today;
            }

            $endDate = $startDate->copy()->addMonths((int)$plan->duration_months);

            $renewData = [
                'contract_number' => 'MC-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
                'member_id' => $existing->member_id,
                'package_id' => $plan->id,
                'coach_id' => $data['coach_id'] ?? $existing->coach_id,
                'price_paid' => $data['price_paid'] ?? $plan->price,
                'remaining_sessions' => $plan->sessions_count,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => 'active',
                'payment_status' => $data['payment_status'] ?? 'pending',
                'notes' => $data['notes'] ?? null,
            ];

            /** @var Membership */
            return $this->membershipRepository->create($renewData);
        });
    }

    /**
     * Freeze membership (pause).
     */
    public function freezeMembership(string $id, ?string $reason = null): Membership
    {
        return $this->transaction(function () use ($id, $reason) {
            /** @var Membership $membership */
            $membership = $this->membershipRepository->findOrFail($id);

            if ($membership->status !== 'active') {
                throw ValidationException::withMessages([
                    'status' => ['Only active memberships can be frozen.'],
                ]);
            }

            $today = Carbon::today()->toDateString();

            // Create pause record
            PackagePause::create([
                'member_package_id' => $membership->id,
                'paused_from' => $today,
                'paused_to' => null,
                'status' => 'active',
                'reason' => $reason,
            ]);

            // Update status
            return $this->membershipRepository->update($membership->id, [
                'status' => 'frozen'
            ]);
        });
    }

    /**
     * Unfreeze membership (resume and extend expiration date).
     */
    public function unfreezeMembership(string $id): Membership
    {
        return $this->transaction(function () use ($id) {
            /** @var Membership $membership */
            $membership = $this->membershipRepository->findOrFail($id);

            if ($membership->status !== 'frozen') {
                throw ValidationException::withMessages([
                    'status' => ['Only frozen memberships can be unfrozen.'],
                ]);
            }

            // Find active pause record
            $pause = PackagePause::where('member_package_id', $membership->id)
                ->whereNull('paused_to')
                ->first();

            $today = Carbon::today();

            if ($pause) {
                $pausedFrom = Carbon::parse($pause->paused_from);
                
                // Calculate total freeze days
                $freezeDays = $pausedFrom->diffInDays($today);

                $pause->update([
                    'paused_to' => $today->toDateString(),
                    'status' => 'ended',
                ]);

                // Shift end date by freeze days
                $newEndDate = Carbon::parse($membership->end_date)->addDays($freezeDays);

                return $this->membershipRepository->update($membership->id, [
                    'end_date' => $newEndDate->toDateString(),
                    'status' => 'active'
                ]);
            }

            // Fallback if no pause record exists
            return $this->membershipRepository->update($membership->id, [
                'status' => 'active'
            ]);
        });
    }

    /**
     * Cancel membership.
     */
    public function cancelMembership(string $id): Membership
    {
        return $this->transaction(function () use ($id) {
            /** @var Membership $membership */
            $membership = $this->membershipRepository->findOrFail($id);

            return $this->membershipRepository->update($membership->id, [
                'status' => 'cancelled'
            ]);
        });
    }

    /**
     * Update membership details.
     */
    public function updateMembership(string $id, array $data): Membership
    {
        return $this->transaction(function () use ($id, $data) {
            /** @var Membership $membership */
            $membership = $this->membershipRepository->findOrFail($id);

            return $this->membershipRepository->update($membership->id, $data);
        });
    }

    /**
     * Soft delete membership.
     */
    public function deleteMembership(string $id): bool
    {
        return $this->transaction(function () use ($id) {
            return $this->membershipRepository->delete($id);
        });
    }
}
