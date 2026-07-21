<?php

declare(strict_types=1);

namespace App\Actions\Membership;

use App\Actions\BaseAction;
use App\Services\MembershipService;
use App\Models\Membership;

class CancelMembershipAction extends BaseAction
{
    public function __construct(protected MembershipService $membershipService)
    {
    }

    public function execute(string $id): Membership
    {
        return $this->membershipService->cancelMembership($id);
    }
}
