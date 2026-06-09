<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Actions\BaseAction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class GetMeAction extends BaseAction
{
    /**
     * Execute the get me action to fetch the currently authenticated user.
     * 
     * @return User|null
     */
    public function execute(): ?User
    {
        /** @var User|null $user */
        $user = Auth::guard('api')->user();

        if ($user) {
            $user->load('roles.permissions');
        }

        return $user;
    }
}
