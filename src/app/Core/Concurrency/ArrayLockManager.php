<?php

namespace App\Core\Concurrency;

/**
 * Array-based Lock Manager for testing environments.
 *
 * This is a mock implementation that doesn't provide real thread-safety
 * but allows tests to run without Swoole extensions.
 */
class ArrayLockManager
{
    /**
     * Execute a callback (no actual locking in test environment).
     *
     * @template T
     * @param string $resourceName The name of the resource to lock
     * @param callable(): T $callback The callback to execute
     * @return T The result of the callback
     */
    public static function execute(string $resourceName, callable $callback): mixed
    {
        // In testing environment, just execute without locking
        return $callback();
    }

    /**
     * Try to execute a callback (always succeeds in test environment).
     *
     * @template T
     * @param string $resourceName The name of the resource to lock
     * @param callable(): T $callback The callback to execute
     * @return T The result of the callback
     */
    public static function tryExecute(string $resourceName, callable $callback): mixed
    {
        return $callback();
    }

    /**
     * Clear all locks (no-op in test environment).
     */
    public static function clearLocks(): void
    {
        // No-op
    }
}
