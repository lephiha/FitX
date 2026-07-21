<?php

declare(strict_types=1);

namespace App\Actions\Checkin;

use App\Actions\BaseAction;
use App\Services\MemberCheckinService;
use App\Models\MemberCheckin;

class CheckinMemberAction extends BaseAction
{
    public function __construct(protected MemberCheckinService $checkinService)
    {
    }

    public function execute(array $data): MemberCheckin
    {
        return $this->checkinService->checkinMember($data);
    }
}
