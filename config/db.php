<?php
// Data masuk: none (config sahaja)
// Table terlibat: none (sambungan sahaja)
// Redirect: none (fail ni di-include oleh fail lain)

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'kolej_laundry';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die('DB connection failed: ' . $conn->connect_error);
}

// Set charset untuk elak isu karakter
$conn->set_charset('utf8mb4');
?>