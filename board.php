<?php
// Data masuk: $_SESSION
// Table terlibat: Tiada (UI dummy)
// Redirect: Ke login.php jika tiada session.

require 'includes/guard.php';
require_login(); 

include 'includes/header.php';
?>

<h2>Live Machine Board (Test Page)</h2>
<p>Ini page dummy untuk test navigation dan Role-Based Access Control.</p>

<?php if ($_SESSION['user_role'] === 'admin'): ?>
    <div class="alert alert-success">Anda adalah Admin. Menu "Admin Dashboard" sepatutnya wujud di atas.</div>
<?php else: ?>
    <div class="alert alert-success">Anda adalah Student. Menu "My History" dan "Report Issue" sepatutnya wujud di atas.</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>