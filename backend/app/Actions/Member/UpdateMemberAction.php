<?php

declare(strict_types=1);

namespace App\Actions\Member;

use App\Actions\BaseAction;
use App\Services\MemberService;
use App\Models\Member;

class UpdateMemberAction extends BaseAction
{
    public function __construct(protected MemberService $memberService)
    {
    }

    /**
     * Execute update member action.
     */
    public function execute(string $id, array $data): Member
    {
        return $this->memberService->updateMember($id, $data);
    }
}
