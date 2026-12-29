<?php
declare(strict_types=1);

define('APP_NAME', 'Kakarot Traval');
define('SUPPORT_PHONE', '0916216298');
define('SUPPORT_EMAIL', 'lienhe@kakarottraval.vn');
define('STUDENT_NAME', 'Dương Thế Sang');
define('STUDENT_ID', 'B2303778');
define('BASE_URL', '/quanlytourdulich');
define('PAYMENT_HMAC_SECRET', getenv('PAYMENT_HMAC_SECRET') ?: 'dev-local-hmac-secret-change-in-prod');

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'ql_tourdulich');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}

