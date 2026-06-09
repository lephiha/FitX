<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\BaseRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Container\Container as App;

abstract class BaseRepository implements BaseRepositoryInterface
{
    protected Model $model;
    
    /**
     * Eager loading relations.
     */
    protected array $with = [];

    public function __construct(protected App $app)
    {
        $this->makeModel();
    }

    /**
     * Specify Model class name.
     */
    abstract public function model(): string;

    /**
     * Resolve the Model from Container.
     */
    protected function makeModel(): Model
    {
        $model = $this->app->make($this->model());

        if (!$model instanceof Model) {
            throw new \RuntimeException("Class {$this->model()} must be an instance of Illuminate\\Database\\Eloquent\\Model");
        }

        return $this->model = $model;
    }

    public function all(array $columns = ['*']): Collection
    {
        $query = $this->model->newQuery();
        if (!empty($this->with)) {
            $query->with($this->with);
        }
        
        $results = $query->get($columns);
        $this->resetRepository();
        
        return $results;
    }

    public function paginate(int $perPage = 15, array $columns = ['*']): LengthAwarePaginator
    {
        $query = $this->model->newQuery();
        if (!empty($this->with)) {
            $query->with($this->with);
        }
        
        $results = $query->paginate($perPage, $columns);
        $this->resetRepository();
        
        return $results;
    }

    public function create(array $data): Model
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(string|int $id, array $data): ?Model
    {
        $record = $this->find($id);
        if ($record) {
            $record->update($data);
            return $record;
        }
        return null;
    }

    public function delete(string|int $id): bool
    {
        $record = $this->find($id);
        if ($record) {
            return (bool)$record->delete();
        }
        return false;
    }

    public function find(string|int $id, array $columns = ['*']): ?Model
    {
        $query = $this->model->newQuery();
        if (!empty($this->with)) {
            $query->with($this->with);
        }
        
        $results = $query->find($id, $columns);
        $this->resetRepository();
        
        return $results;
    }

    public function findOrFail(string|int $id, array $columns = ['*']): Model
    {
        $query = $this->model->newQuery();
        if (!empty($this->with)) {
            $query->with($this->with);
        }
        
        $results = $query->findOrFail($id, $columns);
        $this->resetRepository();
        
        return $results;
    }

    public function findByField(string $field, mixed $value, array $columns = ['*']): Collection
    {
        $query = $this->model->newQuery();
        if (!empty($this->with)) {
            $query->with($this->with);
        }
        
        $results = $query->where($field, $value)->get($columns);
        $this->resetRepository();
        
        return $results;
    }

    public function with(array|string $relations): self
    {
        $this->with = is_string($relations) ? [$relations] : $relations;
        return $this;
    }

    /**
     * Reset internal states like eager loading.
     */
    protected function resetRepository(): void
    {
        $this->with = [];
    }
}
