<?php

declare(strict_types=1);

namespace App\Actions\Member;

use App\Actions\BaseAction;
use App\Services\MemberService;

class DeleteMemberAction extends BaseAction
{
    public function __construct(protected MemberService $memberService)
    {
    }

    /**
     * Execute delete member action.
     */
    public function execute(string $id): bool
    {
        return $this->memberService->deleteMember($id);
    }
}
