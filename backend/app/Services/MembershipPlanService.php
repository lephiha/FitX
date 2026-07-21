<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\MembershipPlanRepositoryInterface;
use App\Models\MembershipPlan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MembershipPlanService extends BaseService
{
    public function __construct(protected MembershipPlanRepositoryInterface $planRepository)
    {
    }

    /**
     * Get paginated list.
     */
    public function getPlans(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->planRepository->getPlans($search, $status, $branchId, $sortBy, $sortOrder, $perPage);
    }

    /**
     * Find by ID.
     */
    public function getPlanById(string $id): MembershipPlan
    {
        /** @var MembershipPlan */
        return $this->planRepository->findOrFail($id);
    }

    /**
     * Create plan.
     */
    public function createPlan(array $data): MembershipPlan
    {
        return $this->transaction(function () use ($data) {
            $data['status'] = $data['status'] ?? 'active';

            // Branch isolation for manager: lock to their branch
            $currentUser = auth('api')->user();
            if ($currentUser && $currentUser->role === 'manager') {
                $data['branch_id'] = $currentUser->branch_id;
            }

            /** @var MembershipPlan */
            return $this->planRepository->create($data);
        });
    }

    /**
     * Update plan.
     */
    public function updatePlan(string $id, array $data): MembershipPlan
    {
        return $this->transaction(function () use ($id, $data) {
            // Branch isolation: managers cannot change branch_id
            $currentUser = auth('api')->user();
            if ($currentUser && $currentUser->role === 'manager') {
                unset($data['branch_id']);
            }

            /** @var MembershipPlan */
            return $this->planRepository->update($id, $data);
        });
    }

    /**
     * Soft delete plan.
     */
    public function deletePlan(string $id): bool
    {
        return $this->transaction(function () use ($id) {
            $this->logInfo('Soft deleting membership plan', ['id' => $id]);
            return $this->planRepository->delete($id);
        });
    }
}
