<?php

namespace App\Core\Storage;

use IteratorAggregate;

/**
 * Interface for table-like storage that works with both Swoole tables and in-memory arrays.
 */
interface TableInterface extends IteratorAggregate
{
    /**
     * Get a value from the table.
     *
     * @param  int|string  $key
     * @return array|null
     */
    public function get($key): ?array;

    /**
     * Set a value in the table.
     *
     * @param  int|string  $key
     * @param  array  $value
     * @return void
     */
    public function set($key, array $value): void;

    /**
     * Delete a value from the table.
     *
     * @param  int|string  $key
     * @return void
     */
    public function del($key): void;
}
