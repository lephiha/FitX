<?php

declare(strict_types=1);

namespace App\Actions\Coach;

use App\Actions\BaseAction;
use App\Services\CoachService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListCoachesAction extends BaseAction
{
    public function __construct(protected CoachService $coachService)
    {
    }

    /**
     * Execute list coaches action.
     */
    public function execute(
        ?string $search = null,
        ?string $specialty = null,
        ?string $status = null,
        ?string $branchId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->coachService->getCoaches(
            $search,
            $specialty,
            $status,
            $branchId,
            $sortBy,
            $sortOrder,
            $perPage
        );
    }
}
