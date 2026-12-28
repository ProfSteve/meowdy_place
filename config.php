<?php
// config.php
// Database configuration and connection

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');
error_reporting(E_ALL);

// Load optional .env file if present
$envFile = __DIR__ . '/.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val, " \t\n\r\0\x0B\"'");
        if (getenv($key) === false) {
            putenv("$key=$val");
        }
    }
}

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '5432');
define('DB_NAME', getenv('DB_NAME') ?: 'postgres');
define('DB_USER', getenv('DB_USER') ?: 'webuser');
define('DB_PASS', getenv('DB_PASS') ?: '');

$conn_string = sprintf(
    "host=%s port=%s dbname=%s user=%s password='%s'",
    DB_HOST,
    DB_PORT,
    DB_NAME,
    DB_USER,
    str_replace(["\\", "'"], ["\\\\", "\\'"], DB_PASS)
);

$db_connection = @pg_connect($conn_string);

if (!$db_connection) {
    error_log('Database connection failed.');
    if (PHP_SAPI !== 'cli') {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    }
    exit(1);
}

$res = pg_query($db_connection, 'SET search_path TO geonotes, public');
if (!$res) {
    error_log('Failed to set search_path: ' . pg_last_error($db_connection));
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start();
}
