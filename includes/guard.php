<?php
// Data masuk: $_SESSION (untuk semak login)
// Table terlibat: Tiada
// Redirect: Ke login.php jika tiada session, atau HTTP 403 jika bukan admin.

if (session_status() === PHP_SESSION_NONE) { session_start(); }

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /laundry-board/login.php?error=unauthorized');
        exit();
    }
}

function require_admin() {
    require_login();
    if ($_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        die("<h1>403 Forbidden</h1><p>You do not have permission to access this page.</p>");
    }
}
?>