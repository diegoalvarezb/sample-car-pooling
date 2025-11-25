<?php

namespace App\Core\Storage;

/**
 * Factory for creating table adapters based on the environment.
 */
class TableFactory
{
    /**
     * Create a table adapter for the given table name.
     *
     * @param  string  $tableName
     * @return TableInterface
     */
    public static function make(string $tableName): TableInterface
    {
        // Use in-memory adapter for testing, Octane adapter for production
        if (app()->environment('testing')) {
            return new ArrayTableAdapter($tableName);
        }

        return new OctaneTableAdapter($tableName);
    }
}
