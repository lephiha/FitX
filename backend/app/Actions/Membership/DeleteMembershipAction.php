<?php

declare(strict_types=1);

namespace App\Actions\Membership;

use App\Actions\BaseAction;
use App\Services\MembershipService;

class DeleteMembershipAction extends BaseAction
{
    public function __construct(protected MembershipService $membershipService)
    {
    }

    public function execute(string $id): bool
    {
        return $this->membershipService->deleteMembership($id);
    }
}
