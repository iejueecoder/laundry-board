<?php
require 'includes/guard.php';
require_login(); 
include 'includes/header.php';
?>

<h2>Live Machine Board</h2>
<p style="margin-bottom: 20px; color: #666;">Auto-updates every 15 seconds.</p>

<!-- Container ni akan diupdate oleh board.js -->
<div class="board-grid" id="board-container">
    <p>Loading machines...</p>
</div>

<!-- Panggil fail JS -->
<script src="/laundry-board/assets/js/board.js"></script>

<?php include 'includes/footer.php'; ?>