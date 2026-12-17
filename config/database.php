<?php
require_once __DIR__ . '/app.php';

$databaseUrl = env_val('DATABASE_URL', '');
$envDriver = env_val('DB_DRIVER', '');
$driver = $envDriver !== '' ? $envDriver : ($databaseUrl !== '' ? 'pgsql' : 'sqlite');

return [
    'default' => $driver,
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => env_val('SQLITE_PATH', __DIR__ . '/../database/dhishan.sqlite'),
        ],
        'pgsql' => [
            'driver' => 'pgsql',
            'url' => $databaseUrl,
            'host' => env_val('PGHOST', env_val('DB_HOST', '')),
            'port' => env_val('PGPORT', env_val('DB_PORT', '6543')),
            'database' => env_val('PGDATABASE', env_val('DB_DATABASE', 'postgres')),
            'username' => env_val('PGUSER', env_val('DB_USERNAME', 'postgres')),
            'password' => env_val('PGPASSWORD', env_val('DB_PASSWORD', '')),
            'sslmode' => env_val('DB_SSLMODE', 'require'),
        ],
    ],
];
