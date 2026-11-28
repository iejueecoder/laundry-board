<?php
// Data masuk: $_SESSION (untuk semak login)
// Table terlibat: Tiada (hanya semak session PHP)
// Redirect: Ke login.php jika tiada session, atau HTTP 403 jika bukan admin.

// Pastikan session bermula
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fungsi untuk pastikan user dah login
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /laundry-board/login.php?error=unauthorized');
        exit();
    }
}

// Fungsi untuk pastikan user adalah admin
function require_admin() {
    require_login(); // Panggil fungsi login dulu
    
    if ($_SESSION['user_role'] !== 'admin') {
        // Jika bukan admin, bagi error 403 Forbidden
        http_response_code(403);
        die("<h1>403 Forbidden</h1><p>You do not have permission to access this page.</p>");
    }
}
?>