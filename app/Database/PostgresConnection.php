<?php

namespace App\Database;

use Illuminate\Database\PostgresConnection as FrameworkPostgresConnection;

class PostgresConnection extends FrameworkPostgresConnection
{
    public function prepareBindings(array $bindings)
    {
        // Keep booleans textual so emulated PDO prepares don't bind them as PostgreSQL integers.
        foreach ($bindings as $key => $value) {
            if (is_bool($value)) {
                $bindings[$key] = $value ? 'true' : 'false';
            }
        }

        return parent::prepareBindings($bindings);
    }
}
