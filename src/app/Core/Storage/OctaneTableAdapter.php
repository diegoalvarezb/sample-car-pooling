<?php

namespace App\Core\Storage;

use Iterator;
use Laravel\Octane\Facades\Octane;

/**
 * Adapter that wraps Swoole tables from Octane for production use.
 */
class OctaneTableAdapter implements TableInterface
{
    /**
     * The underlying Swoole table.
     *
     * @var \Swoole\Table
     */
    private $table;

    /**
     * Create a new adapter instance.
     *
     * @param  string  $tableName
     */
    public function __construct(string $tableName)
    {
        $this->table = Octane::table($tableName);
    }

    /**
     * Get a value from the table.
     */
    public function get($key): ?array
    {
        return $this->table->get($key) ?: null;
    }

    /**
     * Set a value in the table.
     */
    public function set($key, array $value): void
    {
        $this->table->set($key, $value);
    }

    /**
     * Delete a value from the table.
     */
    public function del($key): void
    {
        $this->table->del($key);
    }

    /**
     * Get an iterator to traverse all table entries.
     */
    public function getIterator(): Iterator
    {
        return $this->table;
    }
}
