<?php

declare(strict_types=1);

namespace App\Actions;

use Illuminate\Support\Facades\DB;

abstract class BaseAction
{
    /**
     * Wrap action execution in a database transaction.
     * 
     * @param callable $callback
     * @return mixed
     */
    protected function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }
}
