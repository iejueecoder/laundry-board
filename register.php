<?php
// Data masuk: $_POST['fullname'], $_POST['email'], $_POST['password']
// Table terlibat: user
// Redirect: Ke login.php jika berjaya, kekal di register.php jika gagal.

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
    $fullname = form_text($_POST['fullname'] ?? '', 150);
    $email = form_text($_POST['email'] ?? '', 254);
    $password = $_POST['password'] ?? '';
    if ($fullname === false || $email === false || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password) || strlen($password) > 72 || strpos($password, "\0") !== false) {
        form_redirect('register.php?error=invalid_input');
    }

    if (empty($fullname) || empty($email) || empty($password)) {
        header('Location: register.php?error=empty_fields');
        exit();
    }

    try { $result = register_user($conn, $fullname, $email, $password); }
    catch (mysqli_sql_exception $e) {
        if ((int)$e->getCode() === 1062) form_redirect('register.php?error=email_exists');
        error_log('Registration error: ' . $e->getMessage()); form_redirect('register.php?error=system_error');
    } catch (Throwable $e) { error_log('Registration error: ' . $e->getMessage()); form_redirect('register.php?error=system_error'); }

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
                    elseif ($_GET['error'] == 'invalid_input') echo "Enter a valid name and email. Password must not exceed 72 bytes.";
                    elseif ($_GET['error'] == 'empty_fields') echo "Please fill in all fields.";
                    else echo "An error occurred. Please try again.";
                ?>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= form_escape(form_token()) ?>">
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