<?php
// Data masuk: $_SESSION
// Table terlibat: Tiada
// Redirect: Ke login.php

if (session_status() === PHP_SESSION_NONE) { session_start(); }
$_SESSION = array();
session_destroy();
header('Location: login.php?logout=1');
exit();
?>