<?php

namespace App\Core\Concurrency;

/**
 * Lock facade that automatically chooses the right implementation.
 *
 * Uses Swoole locks in production, array-based locks in testing.
 */
class Lock
{
    /**
     * Execute a callback within a lock.
     *
     * @template T
     * @param string $resourceName The name of the resource to lock
     * @param callable(): T $callback The callback to execute
     * @return T The result of the callback
     */
    public static function execute(string $resourceName, callable $callback): mixed
    {
        if (app()->environment('testing')) {
            return ArrayLockManager::execute($resourceName, $callback);
        }

        return LockManager::execute($resourceName, $callback);
    }

    /**
     * Try to execute a callback within a lock (non-blocking).
     *
     * @template T
     * @param string $resourceName The name of the resource to lock
     * @param callable(): T $callback The callback to execute
     * @return T|null The result of the callback or null if lock failed
     */
    public static function tryExecute(string $resourceName, callable $callback): mixed
    {
        if (app()->environment('testing')) {
            return ArrayLockManager::tryExecute($resourceName, $callback);
        }

        return LockManager::tryExecute($resourceName, $callback);
    }
}
