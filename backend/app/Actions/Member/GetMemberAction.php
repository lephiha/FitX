<?php

declare(strict_types=1);

namespace App\Actions\Member;

use App\Actions\BaseAction;
use App\Services\MemberService;
use App\Models\Member;

class GetMemberAction extends BaseAction
{
    public function __construct(protected MemberService $memberService)
    {
    }

    /**
     * Execute retrieve member action.
     */
    public function execute(string $id): Member
    {
        return $this->memberService->getMemberById($id);
    }
}
