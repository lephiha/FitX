<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Actions\BaseAction;
use App\Services\UserService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListUsersAction extends BaseAction
{
    public function __construct(protected UserService $userService)
    {
    }

    /**
     * Execute list users action.
     */
    public function execute(
        ?string $search = null,
        ?string $role = null,
        ?string $branchId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->userService->getUsers($search, $role, $branchId, $sortBy, $sortOrder, $perPage);
    }
}
