<?php
// Data masuk: $_SESSION['user_id'], $_SESSION['user_role']
// Table terlibat: Tiada
// Redirect: login.php, board.php atau admin/dashboard.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect unauthenticated users to login page
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Redirect users based on their assigned role
if (($_SESSION['user_role'] ?? '') === 'admin') {
    header('Location: admin/dashboard.php');
    exit();
}

// Redirect student users to Live Machine Board
header('Location: board.php');
exit();
