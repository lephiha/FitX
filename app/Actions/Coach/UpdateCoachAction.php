<?php

declare(strict_types=1);

namespace App\Actions\Coach;

use App\Actions\BaseAction;
use App\Services\CoachService;
use App\Models\CoachProfile;

class UpdateCoachAction extends BaseAction
{
    public function __construct(protected CoachService $coachService)
    {
    }

    /**
     * Execute update coach action.
     */
    public function execute(string $id, array $data): CoachProfile
    {
        return $this->coachService->updateCoach($id, $data);
    }
}
