<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $configPath = __DIR__ . DIRECTORY_SEPARATOR . 'config.php';
    if (!is_file($configPath)) {
        http_response_code(500);
        echo "Brak pliku config.php. Skopiuj config.sample.php -> config.php i uzupełnij dane.\n";
        exit;
    }

    /** @var array{db: array{host:string,port:int,name:string,user:string,pass:string,charset:string}} $cfg */
    $cfg = require $configPath;
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $cfg['db']['host'],
        (int)$cfg['db']['port'],
        $cfg['db']['name'],
        $cfg['db']['charset']
    );

    $pdo = new PDO($dsn, $cfg['db']['user'], $cfg['db']['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

