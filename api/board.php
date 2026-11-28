<?php
// Data masuk: $_SESSION (semak login)
// Table terlibat: Tiada (UI utama, data diambil via API)
// Redirect: Ke login.php jika tiada session.

require 'includes/guard.php';
require_login(); 
include 'includes/header.php';
?>

<section>
    <h2>Live Machine Board</h2>
    <p style="margin-bottom: 20px; color: #666;">Auto-updates every 15 seconds.</p>

    <!-- Papar ralat dari URL jika ada (contoh: selepas claim gagal) -->
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($_GET['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Container untuk mesej ralat dari JavaScript (jika API gagal) -->
    <p id="board-message" style="color: red; font-weight: bold;"></p>

    <!-- 
      data-role: Memberitahu JS sama ada user ini 'student' atau 'admin'.
      data-csrf-token: Buat masa ini dikosongkan (akan diisi di masa hadapan).
    -->
    <div class="board-grid" id="board-container" 
         data-role="<?php echo $_SESSION['user_role']; ?>" 
         data-csrf-token="">
        <p>Loading machines...</p>
    </div>

    <!-- Panggil fail JavaScript -->
    <script src="/laundry-board/assets/js/board.js"></script>
</section>

<?php include 'includes/footer.php'; ?>