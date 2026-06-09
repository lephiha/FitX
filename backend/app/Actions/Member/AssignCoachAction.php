<?php

declare(strict_types=1);

namespace App\Actions\Member;

use App\Actions\BaseAction;
use App\Services\MemberService;
use App\Models\Member;

class AssignCoachAction extends BaseAction
{
    public function __construct(protected MemberService $memberService)
    {
    }

    /**
     * Execute assign coach action.
     */
    public function execute(string $id, ?string $coachId): Member
    {
        return $this->memberService->assignCoach($id, $coachId);
    }
}
