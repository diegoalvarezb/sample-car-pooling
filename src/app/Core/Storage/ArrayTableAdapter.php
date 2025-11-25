<?php

namespace App\Core\Storage;

use ArrayIterator;
use Iterator;

/**
 * In-memory table adapter for testing that uses static arrays.
 */
class ArrayTableAdapter implements TableInterface
{
    /**
     * Static storage for all tables.
     * Keyed by table name to keep tables isolated.
     *
     * @var array<string, array<int|string, array>>
     */
    private static array $storage = [];

    /**
     * The table name.
     */
    private string $tableName;

    /**
     * Create a new adapter instance.
     *
     * @param  string  $tableName
     */
    public function __construct(string $tableName)
    {
        $this->tableName = $tableName;

        // Initialize the table storage if it doesn't exist
        if (! isset(self::$storage[$tableName])) {
            self::$storage[$tableName] = [];
        }
    }

    /**
     * Get a value from the table.
     */
    public function get($key): ?array
    {
        return self::$storage[$this->tableName][$key] ?? null;
    }

    /**
     * Set a value in the table.
     */
    public function set($key, array $value): void
    {
        self::$storage[$this->tableName][$key] = $value;
    }

    /**
     * Delete a value from the table.
     */
    public function del($key): void
    {
        unset(self::$storage[$this->tableName][$key]);
    }

    /**
     * Get an iterator to traverse all table entries.
     */
    public function getIterator(): Iterator
    {
        return new ArrayIterator(self::$storage[$this->tableName] ?? []);
    }
}
