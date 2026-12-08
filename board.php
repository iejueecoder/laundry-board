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

// Map known redirect codes to fixed messages; never display raw URL input.
$notice = null;
$error = $_GET['error'] ?? null;
$messages = [
    'already_have_session' => 'You already have an active or overdue laundry session.',
    'invalid_machine' => 'Invalid machine ID.',
    'machine_unavailable' => 'Machine is not available.',
    'machine_in_use' => 'Machine is already in use.',
    'student_not_found' => 'Student account is not available.',
    'system_error' => 'Unable to claim the machine. Please try again.',
    // Compatibility with the previous claim handler during deployment.
    'Machine is not available.' => 'Machine is not available.',
    'Machine is already in use.' => 'Machine is already in use.'
];
if ($error !== null) {
    $notice = [
        'type' => 'error',
        'message' => is_string($error) && isset($messages[$error])
            ? $messages[$error] : 'Unable to claim the machine. Please try again.'
    ];
} elseif (($_GET['msg'] ?? '') === 'claimed') {
    $notice = ['type' => 'success', 'message' => 'Machine claimed successfully!'];
} elseif (($_GET['msg'] ?? '') === 'issue_reported') {
    $notice = ['type' => 'success', 'message' => 'Issue reported successfully.'];
} elseif (($_GET['success'] ?? '') === 'session_ended') {
    $notice = ['type' => 'success', 'message' => 'Laundry session ended successfully.'];
}

include __DIR__ . '/includes/header.php';
?>

<h2>Live Machine Board</h2>

<p style="margin-bottom: 20px; color: #666;">
    Auto-updates every 15 seconds.
</p>

<?php if ($notice !== null): ?>
    <div id="action-feedback" class="alert alert-<?= $notice['type'] === 'success' ? 'success' : 'error' ?>" role="status">
        <?= htmlspecialchars($notice['message'], ENT_QUOTES, 'UTF-8') ?>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const feedback = document.getElementById('action-feedback');
            if (feedback && typeof showToast === 'function') {
                showToast(feedback.textContent.trim(), <?= json_encode($notice['type']) ?>);
                // Retain the accessible alert if the toast script fails to load.
                feedback.hidden = true;
            }
        });
    </script>
<?php endif; ?>

<p id="board-message" role="status"></p>

<div class="board-grid"
     id="board-container"
     data-role="<?= htmlspecialchars($_SESSION['user_role'], ENT_QUOTES, 'UTF-8') ?>"
     data-csrf-token="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

    <p>Loading machines...</p>

</div>

<script src="assets/js/board.js?v=20261208"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
