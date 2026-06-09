<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\MemberRepositoryInterface;
use App\Models\Member;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class MemberService extends BaseService
{
    public function __construct(protected MemberRepositoryInterface $memberRepository)
    {
    }

    /**
     * Get search, filtered, paginated members.
     */
    public function getMembers(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        ?string $assignedCoachId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->memberRepository->getMembers(
            $search,
            $status,
            $branchId,
            $assignedCoachId,
            $sortBy,
            $sortOrder,
            $perPage
        );
    }

    /**
     * Find member by ID.
     */
    public function getMemberById(string $id): Member
    {
        /** @var Member */
        return $this->memberRepository->findOrFail($id);
    }

    /**
     * Create member.
     */
    public function createMember(array $data): Member
    {
        return $this->transaction(function () use ($data) {
            $data['status'] = $data['status'] ?? 'active';

            // Branch isolation for manager: manager is locked to their branch_id
            $currentUser = auth('api')->user();
            if ($currentUser && $currentUser->role === 'manager') {
                $data['branch_id'] = $currentUser->branch_id;
            }

            // If coach is assigned, verify they exist and are a coach
            if (!empty($data['assigned_coach_id'])) {
                $coach = User::find($data['assigned_coach_id']);
                if (!$coach || $coach->role !== 'coach') {
                    throw ValidationException::withMessages([
                        'assigned_coach_id' => ['The assigned user must be a coach.'],
                    ]);
                }
            }

            /** @var Member */
            return $this->memberRepository->create($data);
        });
    }

    /**
     * Update member.
     */
    public function updateMember(string $id, array $data): Member
    {
        return $this->transaction(function () use ($id, $data) {
            // Branch isolation for manager: managers cannot change branch_id
            $currentUser = auth('api')->user();
            if ($currentUser && $currentUser->role === 'manager') {
                unset($data['branch_id']);
            }

            // If coach is assigned, verify they exist and are a coach
            if (!empty($data['assigned_coach_id'])) {
                $coach = User::find($data['assigned_coach_id']);
                if (!$coach || $coach->role !== 'coach') {
                    throw ValidationException::withMessages([
                        'assigned_coach_id' => ['The assigned user must be a coach.'],
                    ]);
                }
            }

            /** @var Member */
            return $this->memberRepository->update($id, $data);
        });
    }

    /**
     * Soft delete member.
     */
    public function deleteMember(string $id): bool
    {
        return $this->transaction(function () use ($id) {
            $this->logInfo('Soft deleting member', ['id' => $id]);
            return $this->memberRepository->delete($id);
        });
    }

    /**
     * Assign coach to member.
     */
    public function assignCoach(string $id, ?string $coachId): Member
    {
        return $this->transaction(function () use ($id, $coachId) {
            $this->logInfo('Assigning coach to member', ['member_id' => $id, 'coach_id' => $coachId]);
            
            if (!empty($coachId)) {
                $coach = User::find($coachId);
                if (!$coach || $coach->role !== 'coach') {
                    throw ValidationException::withMessages([
                        'assigned_coach_id' => ['The assigned user must be a coach.'],
                    ]);
                }
            }

            /** @var Member */
            return $this->memberRepository->update($id, ['assigned_coach_id' => $coachId]);
        });
    }
}
