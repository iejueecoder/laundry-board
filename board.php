<?php
// Data masuk: $_SESSION
// Table terlibat: Tiada (Test UI sahaja)
// Redirect: Ke login.php jika tiada session.

// Panggil guard untuk halang user yang tak login
require 'includes/guard.php';
require_login(); 

include 'includes/header.php';
?>

<h1>Live Machine Board</h1>
<p>Ini page dummy. Ahli C akan sambungkan ke database nanti.</p>

<?php if ($_SESSION['user_role'] === 'admin'): ?>
    <p style="color: green;">Anda adalah Admin. Anda sepatutnya nampak menu "Admin Dashboard" di atas.</p>
<?php else: ?>
    <p style="color: blue;">Anda adalah Student. Anda sepatutnya nampak menu "My History" dan "Report Issue" di atas.</p>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>