<?php
declare(strict_types=1);

// Skopiuj ten plik jako config.php i uzupełnij dane.
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'nauka_tabliczki',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    // Limit czasu testu w sekundach (domyślnie 15 minut = 900).
    'test_time_limit_seconds' => 900,
];
