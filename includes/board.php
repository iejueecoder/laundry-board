
<?php
// Data masuk: $_SESSION['user_id'], $_SESSION['user_role']
// Table terlibat: machine, laundry, user melalui API
// Redirect: login.php jika belum login.

require_once __DIR__ . '/includes/guard.php';

require_login();

header('Cache-Control: no-store');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

include __DIR__ . '/includes/header.php';
?>

<h2>Live Machine Board</h2>

<p style="margin-bottom: 20px; color: #666;">
    Auto-updates every 15 seconds.
</p>

<?php if (($_GET['success'] ?? '') === 'session_ended'): ?>
    <p style="color: green;" role="status">
        Laundry session ended successfully.
    </p>
<?php endif; ?>

<p id="board-message" role="status"></p>

<div class="board-grid"
     id="board-container"
     data-role="<?= htmlspecialchars($_SESSION['user_role'], ENT_QUOTES, 'UTF-8') ?>"
     data-csrf-token="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

    <p>Loading machines...</p>

</div>

<script src="assets/js/board.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
