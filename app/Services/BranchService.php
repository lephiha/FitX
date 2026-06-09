<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Models\Branch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BranchService extends BaseService
{
    public function __construct(protected BranchRepositoryInterface $branchRepository)
    {
    }

    /**
     * Get list of branches.
     */
    public function getBranches(
        ?string $search = null,
        ?string $status = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->branchRepository->getBranches($search, $status, $sortBy, $sortOrder, $perPage);
    }

    /**
     * Get branch by ID.
     */
    public function getBranchById(string $id): Branch
    {
        /** @var Branch */
        return $this->branchRepository->findOrFail($id);
    }

    /**
     * Create a new branch.
     */
    public function createBranch(array $data): Branch
    {
        return $this->transaction(function () use ($data) {
            $this->logInfo('Creating a new branch', ['code' => $data['code']]);
            /** @var Branch */
            return $this->branchRepository->create($data);
        });
    }

    /**
     * Update an existing branch.
     */
    public function updateBranch(string $id, array $data): Branch
    {
        return $this->transaction(function () use ($id, $data) {
            $this->logInfo('Updating branch', ['id' => $id]);
            /** @var Branch */
            return $this->branchRepository->update($id, $data);
        });
    }

    /**
     * Delete a branch (Soft Delete).
     */
    public function deleteBranch(string $id): bool
    {
        return $this->transaction(function () use ($id) {
            $this->logInfo('Deleting branch', ['id' => $id]);
            return $this->branchRepository->delete($id);
        });
    }
}
