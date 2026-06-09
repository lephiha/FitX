<?php

declare(strict_types=1);

namespace App\Actions\Coach;

use App\Actions\BaseAction;
use App\Services\CoachService;
use App\Models\CoachProfile;

class CreateCoachAction extends BaseAction
{
    public function __construct(protected CoachService $coachService)
    {
    }

    /**
     * Execute create coach action.
     */
    public function execute(array $data): CoachProfile
    {
        return $this->coachService->createCoach($data);
    }
}
