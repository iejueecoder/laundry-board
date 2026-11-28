<?php
// Data masuk: $_POST['fullname'], $_POST['email'], $_POST['password']
// Table terlibat: user (SELECT untuk semak email, INSERT untuk daftar)
// Redirect: Ke login.php jika berjaya, kekal di register.php jika gagal.

// Panggil fail sambungan dan fungsi auth
require 'config/db.php';
require 'includes/auth.php';

// Jika user dah login, tak perlu ke page register
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (isset($_SESSION['user_id'])) {
    header('Location: board.php'); // Dah login, pergi ke board
    exit();
}

// ---------------------------------------------------
// BAHAGIAN HANDLER (Proses borang jika di-submit)
// ---------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Ambil data & buang ruang kosong (trim)
    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $password = $_POST['password']; // Jangan trim password

    // 2. Validasi asas (pastikan tak kosong)
    if (empty($fullname) || empty($email) || empty($password)) {
        header('Location: register.php?error=empty_fields');
        exit();
    }

    // 3. Panggil fungsi register_user() dari includes/auth.php
    $result = register_user($conn, $fullname, $email, $password);

    // 4. Redirect berdasarkan hasil
    if ($result === "success") {
        header('Location: login.php?registered=1');
        exit();
    } elseif ($result === "email_exists") {
        header('Location: register.php?error=email_exists');
        exit();
    } else {
        header('Location: register.php?error=system_error');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Laundry Board</title>
    <!-- Nanti kita akan sambung ke fail CSS di Fasa 6 -->
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { text-align: center; color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="email"], input[type="password"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background-color: #28a745; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        button:hover { background-color: #218838; }
        .error { color: red; background: #ffe6e6; padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center; font-size: 14px;}
        .login-link { text-align: center; margin-top: 15px; display: block; font-size: 14px; }
    </style>
</head>
<body>

<div class="container">
    <h2>Create an Account</h2>

    <!-- Papar mesej ralat jika ada -->
    <?php if (isset($_GET['error'])): ?>
        <div class="error">
            <?php 
                if ($_GET['error'] == 'email_exists') echo "Email is already registered. Try another.";
                elseif ($_GET['error'] == 'empty_fields') echo "Please fill in all fields.";
                else echo "An error occurred. Please try again.";
            ?>
        </div>
    <?php endif; ?>

    <!-- BAHAGIAN UI (Borang HTML) -->
    <form action="register.php" method="POST">
        <div class="form-group">
            <label for="fullname">Full Name</label>
            <input type="text" id="fullname" name="fullname" required placeholder="Enter your full name">
        </div>
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required placeholder="Enter your email">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required placeholder="Create a password">
        </div>
        <button type="submit">Register</button>
    </form>

    <a href="login.php" class="login-link">Already have an account? Login here.</a>
</div>

</body>
</html>