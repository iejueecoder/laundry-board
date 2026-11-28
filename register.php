<?php
// Data masuk: $_POST['fullname'], $_POST['email'], $_POST['password']
// Table terlibat: user
// Redirect: Ke login.php jika berjaya, kekal di register.php jika gagal.

require 'config/db.php';
require 'includes/auth.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (isset($_SESSION['user_id'])) {
    header('Location: board.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($fullname) || empty($email) || empty($password)) {
        header('Location: register.php?error=empty_fields');
        exit();
    }

    $result = register_user($conn, $fullname, $email, $password);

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

include 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <h2>Create an Account</h2>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php 
                    if ($_GET['error'] == 'email_exists') echo "Email is already registered. Try another.";
                    elseif ($_GET['error'] == 'empty_fields') echo "Please fill in all fields.";
                    else echo "An error occurred. Please try again.";
                ?>
            </div>
        <?php endif; ?>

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
            <button type="submit" class="btn-primary">Register</button>
        </form>

        <a href="login.php" class="auth-link">Already have an account? Login here.</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>