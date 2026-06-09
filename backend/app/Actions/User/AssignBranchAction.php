<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Actions\BaseAction;
use App\Services\UserService;
use App\Models\User;

class AssignBranchAction extends BaseAction
{
    public function __construct(protected UserService $userService)
    {
    }

    /**
     * Execute assign branch action.
     */
    public function execute(string $id, ?string $branchId): User
    {
        return $this->userService->assignBranch($id, $branchId);
    }
}
