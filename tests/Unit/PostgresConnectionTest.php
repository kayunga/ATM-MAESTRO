<?php

use App\Database\PostgresConnection;

it('binds booleans as PostgreSQL boolean literals', function () {
    $connection = new PostgresConnection(new PDO('sqlite::memory:'));

    expect($connection->prepareBindings([true, false]))
        ->toBe(['true', 'false']);
});
