<?php

// Load database configuration.
$config = require __DIR__ . '/config.local.php';

// Enable MySQLi exception handling.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Establish database connection.
    $conn = new mysqli(
        $config['host'],
        $config['username'],
        $config['password'],
        $config['database'],
        $config['port']
    );

    // Set character encoding.
    $conn->set_charset('utf8mb4');

} catch (mysqli_sql_exception $e) {
    // Log technical errors without exposing credentials.
    error_log($e->getMessage());

    http_response_code(500);
    exit('Database connection failed.');
}