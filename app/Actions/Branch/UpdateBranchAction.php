<?php

declare(strict_types=1);

namespace App\Actions\Branch;

use App\Actions\BaseAction;
use App\Services\BranchService;
use App\Models\Branch;

class UpdateBranchAction extends BaseAction
{
    public function __construct(protected BranchService $branchService)
    {
    }

    /**
     * Execute update branch action.
     */
    public function execute(string $id, array $data): Branch
    {
        return $this->branchService->updateBranch($id, $data);
    }
}
