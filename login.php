<?php
// Data masuk: $_POST['email'], $_POST['password']
// Table terlibat: user
// Redirect: Ke board.php (student) atau admin/dashboard.php (admin) jika berjaya.

require 'config/db.php';
require 'includes/auth.php';

require_once __DIR__ . '/includes/forms.php';
header('Cache-Control: no-store');
form_token();
if (isset($_SESSION['user_id'])) {
    header('Location: index.php'); 
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    form_require_post();
    $email = form_text($_POST['email'] ?? '', 254);
    $password = $_POST['password'] ?? '';
    if ($email === false || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password) || strlen($password) > 4096) {
        form_redirect('login.php?error=invalid');
    }

    if (empty($email) || empty($password)) {
        header('Location: login.php?error=empty');
        exit();
    }

    try { $role = login_user($conn, $email, $password); }
    catch (Throwable $e) { error_log('Login error: ' . $e->getMessage()); form_redirect('login.php?error=system_error'); }

    if ($role === 'student') {
        header('Location: board.php');
        exit();
    } elseif ($role === 'admin') {
        header('Location: admin/dashboard.php');
        exit();
    } else {
        header('Location: login.php?error=invalid');
        exit();
    }
}

include 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <h2>Login to Laundry Board</h2>

        <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success">Registration successful! Please login.</div>
        <?php endif; ?>
        
        <?php if (isset($_GET['logout'])): ?>
            <div class="alert alert-success">You have been logged out.</div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php 
                    if ($_GET['error'] == 'invalid') echo "Invalid email or password.";
                    elseif ($_GET['error'] == 'empty') echo "Please fill in both fields.";
                    elseif ($_GET['error'] == 'unauthorized') echo "Please login to access that page.";
                    else echo "An error occurred.";
                ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= form_escape(form_token()) ?>">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required placeholder="Enter your email">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter your password">
            </div>
            <button type="submit" class="btn-primary">Login</button>
        </form>

        <a href="register.php" class="auth-link">Don't have an account? Register here.</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>