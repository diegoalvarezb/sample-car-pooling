<?php

namespace App\Core\Concurrency;

use Swoole\Lock;

/**
 * Lock Manager for thread-safe operations.
 *
 * Provides mutex locks to prevent race conditions in concurrent environments.
 * Uses Swoole Locks for inter-worker synchronization.
 */
class LockManager
{
    /**
     * @var array<string, Lock>
     */
    private static array $locks = [];

    /**
     * Get or create a lock for a specific resource.
     */
    public static function getLock(string $resourceName): Lock
    {
        if (!isset(self::$locks[$resourceName])) {
            // SWOOLE_LOCK_MUTEX: Traditional mutex lock, works across workers
            self::$locks[$resourceName] = new Lock(SWOOLE_MUTEX);
        }

        return self::$locks[$resourceName];
    }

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
        $lock = self::getLock($resourceName);

        try {
            $lock->lock();
            return $callback();
        } finally {
            $lock->unlock();
        }
    }

    /**
     * Try to execute a callback within a lock (non-blocking).
     * Returns null if lock cannot be acquired.
     *
     * @template T
     * @param string $resourceName The name of the resource to lock
     * @param callable(): T $callback The callback to execute
     * @return T|null The result of the callback or null if lock failed
     */
    public static function tryExecute(string $resourceName, callable $callback): mixed
    {
        $lock = self::getLock($resourceName);

        if ($lock->trylock()) {
            try {
                return $callback();
            } finally {
                $lock->unlock();
            }
        }

        return null;
    }

    /**
     * Clear all locks (useful for testing).
     */
    public static function clearLocks(): void
    {
        self::$locks = [];
    }
}
