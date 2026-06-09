<?php

declare(strict_types=1);

namespace App\Actions\Branch;

use App\Actions\BaseAction;
use App\Services\BranchService;
use App\Models\Branch;

class CreateBranchAction extends BaseAction
{
    public function __construct(protected BranchService $branchService)
    {
    }

    /**
     * Execute create branch action.
     */
    public function execute(array $data): Branch
    {
        return $this->branchService->createBranch($data);
    }
}
