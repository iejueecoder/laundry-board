<?php
// Data masuk: $_SESSION (session yang tengah aktif)
// Table terlibat: Tiada
// Redirect: Ke login.php dengan mesej berjaya logout.

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Kosongkan semua data session
$_SESSION = array();

// Hancurkan session
session_destroy();

// Redirect ke login page
header('Location: login.php?logout=1');
exit();
?>