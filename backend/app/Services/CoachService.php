<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\CoachProfileRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Models\CoachProfile;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class CoachService extends BaseService
{
    public function __construct(
        protected CoachProfileRepositoryInterface $coachRepository,
        protected UserRepositoryInterface $userRepository,
        protected RoleRepositoryInterface $roleRepository
    ) {
    }

    /**
     * Get search and paginated list of coaches.
     */
    public function getCoaches(
        ?string $search = null,
        ?string $specialty = null,
        ?string $status = null,
        ?string $branchId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->coachRepository->with(['user', 'user.roles'])->getCoaches(
            $search,
            $specialty,
            $status,
            $branchId,
            $sortBy,
            $sortOrder,
            $perPage
        );
    }

    /**
     * Get coach by profile ID.
     */
    public function getCoachById(string $id): CoachProfile
    {
        /** @var CoachProfile */
        return $this->coachRepository->with(['user', 'user.roles'])->findOrFail($id);
    }

    /**
     * Create a new coach user and profile.
     */
    public function createCoach(array $data): CoachProfile
    {
        return $this->transaction(function () use ($data) {
            $this->logInfo('Creating coach user and profile', ['email' => $data['email'] ?? null]);

            // Branch Isolation for Manager: enforce manager's branch
            $currentUser = auth('api')->user();
            if ($currentUser && $currentUser->role === 'manager') {
                $data['branch_id'] = $currentUser->branch_id;
            }

            // 1. Create the User record (forces role = coach)
            $userData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => 'coach',
                'status' => 'active',
                'branch_id' => $data['branch_id'] ?? null,
            ];

            /** @var User $user */
            $user = $this->userRepository->create($userData);

            // 2. Assign the coach role in RBAC
            $coachRole = $this->roleRepository->findByName('coach');
            if ($coachRole) {
                $user->roles()->sync([$coachRole->id]);
            }

            // 3. Create the CoachProfile record
            $profileData = [
                'user_id' => $user->id,
                'employee_code' => $data['employee_code'],
                'specialties' => $data['specialties'] ?? [],
                'experience_years' => $data['experience_years'] ?? 0,
                'certifications' => $data['certifications'] ?? [],
                'bio' => $data['bio'] ?? null,
                'avatar_url' => $data['avatar_url'] ?? null,
                'rating' => $data['rating'] ?? 5.00,
                'status' => $data['status'] ?? 'active',
            ];

            /** @var CoachProfile */
            return $this->coachRepository->create($profileData);
        });
    }

    /**
     * Update an existing coach and their profile.
     */
    public function updateCoach(string $id, array $data): CoachProfile
    {
        return $this->transaction(function () use ($id, $data) {
            $this->logInfo('Updating coach profile', ['id' => $id]);

            /** @var CoachProfile $profile */
            $profile = $this->coachRepository->findOrFail($id);
            $user = $profile->user;

            // Branch Isolation for Manager: managers cannot change branch
            $currentUser = auth('api')->user();
            if ($currentUser && $currentUser->role === 'manager') {
                unset($data['branch_id']);
            }

            // 1. Update the User record
            $userData = [];
            if (isset($data['name'])) $userData['name'] = $data['name'];
            if (isset($data['email'])) $userData['email'] = $data['email'];
            if (isset($data['phone'])) $userData['phone'] = $data['phone'];
            if (isset($data['branch_id'])) $userData['branch_id'] = $data['branch_id'];
            if (!empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }

            if (!empty($userData)) {
                $this->userRepository->update($user->id, $userData);
            }

            // 2. Update the CoachProfile record
            $profileData = [];
            if (isset($data['employee_code'])) $profileData['employee_code'] = $data['employee_code'];
            if (isset($data['specialties'])) $profileData['specialties'] = $data['specialties'];
            if (isset($data['experience_years'])) $profileData['experience_years'] = $data['experience_years'];
            if (isset($data['certifications'])) $profileData['certifications'] = $data['certifications'];
            if (isset($data['bio'])) $profileData['bio'] = $data['bio'];
            if (isset($data['avatar_url'])) $profileData['avatar_url'] = $data['avatar_url'];
            if (isset($data['rating'])) $profileData['rating'] = $data['rating'];
            if (isset($data['status'])) $profileData['status'] = $data['status'];

            /** @var CoachProfile */
            return $this->coachRepository->update($id, $profileData);
        });
    }

    /**
     * Activate a coach profile.
     */
    public function activateCoach(string $id): CoachProfile
    {
        return $this->transaction(function () use ($id) {
            $this->logInfo('Activating coach profile', ['id' => $id]);
            /** @var CoachProfile */
            return $this->coachRepository->update($id, ['status' => 'active']);
        });
    }

    /**
     * Deactivate a coach profile.
     */
    public function deactivateCoach(string $id): CoachProfile
    {
        return $this->transaction(function () use ($id) {
            $this->logInfo('Deactivating coach profile', ['id' => $id]);
            /** @var CoachProfile */
            return $this->coachRepository->update($id, ['status' => 'inactive']);
        });
    }
}
