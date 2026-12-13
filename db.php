<?php
require_once __DIR__ . '/includes/config.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Manila');
try {
    $conn = new mysqli(
        app_config('ELISTA_DB_HOST', 'localhost'),
        app_config('ELISTA_DB_USER', 'root'),
        app_config('ELISTA_DB_PASSWORD'),
        app_config('ELISTA_DB_NAME', 'u531175977_elista'),
        (int) app_config('ELISTA_DB_PORT', '3306')
    );
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+08:00'");
} catch (mysqli_sql_exception $error) {
    error_log('E-LISTA database connection failed.');
    http_response_code(503);
    exit('The database is temporarily unavailable.');
}

