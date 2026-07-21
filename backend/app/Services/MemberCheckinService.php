<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\MemberCheckinRepositoryInterface;
use App\Models\MemberCheckin;
use App\Models\Membership;
use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class MemberCheckinService extends BaseService
{
    public function __construct(protected MemberCheckinRepositoryInterface $checkinRepository)
    {
    }

    /**
     * Get paginated check-ins.
     */
    public function getCheckins(
        ?string $search = null,
        ?string $branchId = null,
        ?string $memberId = null,
        ?string $date = null,
        string $sortBy = 'checkin_time',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->checkinRepository->getCheckins($search, $branchId, $memberId, $date, $sortBy, $sortOrder, $perPage);
    }

    /**
     * Perform member check-in.
     */
    public function checkinMember(array $data): MemberCheckin
    {
        return $this->transaction(function () use ($data) {
            $member = Member::findOrFail($data['member_id']);
            $branchId = $data['branch_id'] ?? $member->branch_id;

            $today = Carbon::today()->toDateString();

            // Validate that member has an active membership/contract
            /** @var Membership $activeContract */
            $activeContract = Membership::where('member_id', $member->id)
                ->where('status', 'active')
                ->where('start_date', '<=', $today)
                ->where('end_date', '>=', $today)
                ->first();

            if (!$activeContract) {
                // Check if they have a frozen membership
                $frozen = Membership::where('member_id', $member->id)
                    ->where('status', 'frozen')
                    ->first();
                if ($frozen) {
                    throw ValidationException::withMessages([
                        'member_id' => ['Check-in failed. Member\'s membership is currently frozen.'],
                    ]);
                }

                throw ValidationException::withMessages([
                    'member_id' => ['Check-in failed. Member has no active membership plan.'],
                ]);
            }

            // If it is session-based, verify remaining sessions count
            if ($activeContract->remaining_sessions <= 0 && $activeContract->plan->sessions_count > 0) {
                throw ValidationException::withMessages([
                    'member_id' => ['Check-in failed. Membership has 0 remaining sessions.'],
                ]);
            }

            // Decrement remaining sessions if plan is session-bound
            if ($activeContract->plan->sessions_count > 0) {
                $activeContract->decrement('remaining_sessions');
            }

            // Record check-in
            $checkin = $this->checkinRepository->create([
                'member_id' => $member->id,
                'branch_id' => $branchId,
                'checkin_time' => Carbon::now()->toDateTimeString(),
            ]);

            /** @var MemberCheckin */
            return $checkin;
        });
    }

    /**
     * Perform member check-out.
     */
    public function checkoutMember(string $id): MemberCheckin
    {
        return $this->transaction(function () use ($id) {
            /** @var MemberCheckin $checkin */
            $checkin = $this->checkinRepository->findOrFail($id);

            if ($checkin->checkout_time !== null) {
                throw ValidationException::withMessages([
                    'checkin' => ['Member has already checked out.'],
                ]);
            }

            return $this->checkinRepository->update($checkin->id, [
                'checkout_time' => Carbon::now()->toDateTimeString(),
            ]);
        });
    }
}
