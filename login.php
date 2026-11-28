<?php
// Data masuk: $_POST['email'], $_POST['password']
// Table terlibat: user (SELECT untuk dapatkan user dan verify password)
// Redirect: Ke board.php (student) atau admin/dashboard.php (admin) jika berjaya.

require 'config/db.php';
require 'includes/auth.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Kalau user dah login, redirect ke board
if (isset($_SESSION['user_id'])) {
    header('Location: board.php'); 
    exit();
}

// ---------------------------------------------------
// BAHAGIAN HANDLER (Proses Login)
// ---------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        header('Location: login.php?error=empty');
        exit();
    }

    // Panggil fungsi login_user() dari includes/auth.php
    $role = login_user($conn, $email, $password);

    if ($role === 'student') {
        header('Location: board.php');
        exit();
    } elseif ($role === 'admin') {
        header('Location: admin/dashboard.php');
        exit();
    } else {
        // Login gagal
        header('Location: login.php?error=invalid');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Laundry Board</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { text-align: center; color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="email"], input[type="password"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background-color: #007bff; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        button:hover { background-color: #0056b3; }
        .error { color: red; background: #ffe6e6; padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center; font-size: 14px;}
        .success { color: green; background: #e6ffe6; padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center; font-size: 14px;}
        .register-link { text-align: center; margin-top: 15px; display: block; font-size: 14px; }
    </style>
</head>
<body>

<div class="container">
    <h2>Login to Laundry Board</h2>

    <!-- Papar mesej dari URL parameters -->
    <?php if (isset($_GET['registered'])): ?>
        <div class="success">Registration successful! Please login.</div>
    <?php endif; ?>
    
    <?php if (isset($_GET['logout'])): ?>
        <div class="success">You have been logged out.</div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="error">
            <?php 
                if ($_GET['error'] == 'invalid') echo "Invalid email or password.";
                elseif ($_GET['error'] == 'empty') echo "Please fill in both fields.";
                elseif ($_GET['error'] == 'unauthorized') echo "Please login to access that page.";
                else echo "An error occurred.";
            ?>
        </div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required placeholder="Enter your email">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required placeholder="Enter your password">
        </div>
        <button type="submit">Login</button>
    </form>

    <a href="register.php" class="register-link">Don't have an account? Register here.</a>
</div>

</body>
</html>