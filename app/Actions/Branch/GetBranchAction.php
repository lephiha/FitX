<?php

declare(strict_types=1);

namespace App\Actions\Branch;

use App\Actions\BaseAction;
use App\Services\BranchService;
use App\Models\Branch;

class GetBranchAction extends BaseAction
{
    public function __construct(protected BranchService $branchService)
    {
    }

    /**
     * Execute get branch by ID action.
     */
    public function execute(string $id): Branch
    {
        return $this->branchService->getBranchById($id);
    }
}
