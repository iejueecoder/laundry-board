<?php
// Data masuk: $_SESSION, $_POST['csrf_token'].
// Table terlibat: Tiada.
// Redirect: login.php selepas POST logout.
require_once __DIR__ . '/includes/forms.php';
header('Cache-Control: no-store');
if (!isset($_SESSION['user_id'])) form_redirect('login.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    form_require_post();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    form_redirect('login.php?logout=1');
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { header('Allow: GET, POST'); http_response_code(405); exit('Method Not Allowed.'); }
include __DIR__ . '/includes/header.php';
?>
<h2>Log out?</h2>
<form method="POST" action="logout.php">
    <input type="hidden" name="csrf_token" value="<?= form_escape(form_token()) ?>">
    <button class="btn-logout" type="submit">Confirm Logout</button>
    <a href="index.php">Cancel</a>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
