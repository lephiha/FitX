<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

abstract class BaseService
{
    /**
     * Execute a database transaction safely.
     *
     * @param callable $callback
     * @return mixed
     * 
     * @throws Throwable
     */
    protected function transaction(callable $callback): mixed
    {
        DB::beginTransaction();

        try {
            $result = $callback();
            DB::commit();
            return $result;
        } catch (Throwable $e) {
            DB::rollBack();
            
            $this->logError('Database Transaction Failed and Rolled Back', $e);
            
            throw $e;
        }
    }

    /**
     * Log info with Service context.
     */
    protected function logInfo(string $message, array $context = []): void
    {
        Log::info("[Service: " . static::class . "] $message", $context);
    }

    /**
     * Log error with Service context.
     */
    protected function logError(string $message, Throwable $exception, array $context = []): void
    {
        Log::error("[Service: " . static::class . "] $message: " . $exception->getMessage(), array_merge([
            'exception' => $exception,
            'trace' => $exception->getTraceAsString()
        ], $context));
    }
}
