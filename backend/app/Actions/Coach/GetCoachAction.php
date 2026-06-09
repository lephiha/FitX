<?php

declare(strict_types=1);

namespace App\Actions\Coach;

use App\Actions\BaseAction;
use App\Services\CoachService;
use App\Models\CoachProfile;

class GetCoachAction extends BaseAction
{
    public function __construct(protected CoachService $coachService)
    {
    }

    /**
     * Execute get coach action.
     */
    public function execute(string $id): CoachProfile
    {
        return $this->coachService->getCoachById($id);
    }
}
