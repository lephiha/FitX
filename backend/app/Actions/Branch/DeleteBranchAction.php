<?php

declare(strict_types=1);

namespace App\Actions\Branch;

use App\Actions\BaseAction;
use App\Services\BranchService;

class DeleteBranchAction extends BaseAction
{
    public function __construct(protected BranchService $branchService)
    {
    }

    /**
     * Execute delete branch action.
     */
    public function execute(string $id): bool
    {
        return $this->branchService->deleteBranch($id);
    }
}
