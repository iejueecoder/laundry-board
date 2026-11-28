<?php
// Fail ini di-include di bahagian atas setiap page untuk paparkan Navbar
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kolej Laundry Board</title>
    <style>
        /* CSS Navbar asas (Nanti Ahli E akan upgrade di Fasa 6) */
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background-color: #f4f4f9; }
        .navbar { background-color: #333; overflow: hidden; display: flex; justify-content: space-between; padding: 10px 20px; align-items: center; }
        .navbar a { color: white; text-decoration: none; padding: 10px 15px; font-size: 16px; }
        .navbar a:hover { background-color: #555; border-radius: 4px; }
        .nav-links { display: flex; gap: 10px; }
        .user-info { color: #ddd; font-size: 14px; }
        .container { max-width: 1000px; margin: 20px auto; padding: 0 20px; }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="nav-links">
        <a href="/laundry-board/index.php" style="font-weight: bold; font-size: 18px;">🧺 Laundry Board</a>
        
        <?php if (isset($_SESSION['user_id'])): ?>
            <!-- Menu untuk Student & Admin -->
            <a href="/laundry-board/board.php">Live Board</a>
            
            <?php if ($_SESSION['user_role'] === 'student'): ?>
                <!-- Menu khusus Student -->
                <a href="/laundry-board/history.php">My History</a>
                <a href="/laundry-board/report_issue.php">Report Issue</a>
            <?php elseif ($_SESSION['user_role'] === 'admin'): ?>
                <!-- Menu khusus Admin -->
                <a href="/laundry-board/admin/dashboard.php">Admin Dashboard</a>
            <?php endif; ?>
            
        <?php endif; ?>
    </div>

    <div class="user-info">
        <?php if (isset($_SESSION['user_id'])): ?>
            Role: <strong><?php echo ucfirst($_SESSION['user_role']); ?></strong> | 
            <a href="/laundry-board/logout.php" style="color: #ff6b6b; padding: 5px;">Logout</a>
        <?php else: ?>
            <a href="/laundry-board/login.php">Login</a>
            <a href="/laundry-board/register.php">Register</a>
        <?php endif; ?>
    </div>
</nav>

<main class="container">
    <!-- Kandungan page akan bermula di bawah ini -->