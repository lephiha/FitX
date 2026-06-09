<?php

declare(strict_types=1);

namespace App\Actions\Branch;

use App\Actions\BaseAction;
use App\Services\BranchService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListBranchesAction extends BaseAction
{
    public function __construct(protected BranchService $branchService)
    {
    }

    /**
     * Execute list branches action.
     */
    public function execute(
        ?string $search = null,
        ?string $status = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->branchService->getBranches($search, $status, $sortBy, $sortOrder, $perPage);
    }
}
