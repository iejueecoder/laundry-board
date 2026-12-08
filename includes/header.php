<?php
// Data masuk: $_SESSION
// Table terlibat: Tiada
// Redirect: Tiada
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kolej Laundry Board</title>
    <link rel="stylesheet" href="/laundry-board/assets/css/style.css">
    <script src="/laundry-board/assets/js/toast.js"></script>
</head>
<body>

<!-- Tag <header> untuk bahagian atas page -->
<header>
    <nav class="navbar">
        <div class="nav-links">
            <a href="/laundry-board/index.php" class="brand">🧺 Laundry Board</a>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="/laundry-board/board.php">Live Board</a>
                
                <?php if ($_SESSION['user_role'] === 'student'): ?>
                    <a href="/laundry-board/history.php">My History</a>
                    <a href="/laundry-board/report_issue.php">Report Issue</a>
                <?php elseif ($_SESSION['user_role'] === 'admin'): ?>
                    <a href="/laundry-board/admin/dashboard.php">Admin Dashboard</a>
                <?php endif; ?>
                
            <?php endif; ?>
        </div>

        <div class="user-info">
            <?php if (isset($_SESSION['user_id'])): ?>
                Role: <strong><?php echo ucfirst($_SESSION['user_role']); ?></strong> | 
                <a href="/laundry-board/logout.php" class="btn-logout">Logout</a>
            <?php else: ?>
                <a href="/laundry-board/login.php">Login</a>
                <a href="/laundry-board/register.php">Register</a>
            <?php endif; ?>
        </div>
    </nav>
</header>

<!-- Container untuk Toast Notification -->
<div id="toast-container"></div>

<!-- Tag <main> untuk kandungan utama -->
<main class="container">