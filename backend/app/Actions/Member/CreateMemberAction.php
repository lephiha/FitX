<?php

declare(strict_types=1);

namespace App\Actions\Member;

use App\Actions\BaseAction;
use App\Services\MemberService;
use App\Models\Member;

class CreateMemberAction extends BaseAction
{
    public function __construct(protected MemberService $memberService)
    {
    }

    /**
     * Execute create member action.
     */
    public function execute(array $data): Member
    {
        return $this->memberService->createMember($data);
    }
}
