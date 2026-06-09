<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BaseRepositoryInterface
{
    /**
     * Get all records.
     *
     * @param array $columns
     * @return Collection
     */
    public function all(array $columns = ['*']): Collection;

    /**
     * Paginate records.
     *
     * @param int $perPage
     * @param array $columns
     * @return LengthAwarePaginator
     */
    public function paginate(int $perPage = 15, array $columns = ['*']): LengthAwarePaginator;

    /**
     * Create a new record.
     *
     * @param array $data
     * @return Model
     */
    public function create(array $data): Model;

    /**
     * Update an existing record.
     *
     * @param string|int $id
     * @param array $data
     * @return Model|null
     */
    public function update(string|int $id, array $data): ?Model;

    /**
     * Delete a record.
     *
     * @param string|int $id
     * @return bool
     */
    public function delete(string|int $id): bool;

    /**
     * Find a record by ID.
     *
     * @param string|int $id
     * @param array $columns
     * @return Model|null
     */
    public function find(string|int $id, array $columns = ['*']): ?Model;

    /**
     * Find a record by ID or throw exception.
     *
     * @param string|int $id
     * @param array $columns
     * @return Model
     * 
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findOrFail(string|int $id, array $columns = ['*']): Model;

    /**
     * Find records by field.
     *
     * @param string $field
     * @param mixed $value
     * @param array $columns
     * @return Collection
     */
    public function findByField(string $field, mixed $value, array $columns = ['*']): Collection;

    /**
     * Load relationships for eager loading.
     *
     * @param array|string $relations
     * @return self
     */
    public function with(array|string $relations): self;
}
