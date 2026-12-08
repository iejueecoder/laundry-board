<?php

date_default_timezone_set('Asia/Kuala_Lumpur');

$host = 'sql107.infinityfree.com';
$user = 'if0_43555917';
$pass = 'Webblast67';
$db = 'if0_43555917_kolej_laundry';
$port = 3306;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $db, $port);
    $conn->set_charset('utf8mb4');
    $conn->query("SET SESSION time_zone = '+08:00'");
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Database connection failed.');
}