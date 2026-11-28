<?php
// Data masuk: $_POST['machine_id'], $_SESSION['user_id']
// Table terlibat: machine (SELECT FOR UPDATE), laundry (SELECT, INSERT)
// Redirect: Ke board.php (berjaya atau gagal)

require 'config/db.php';
require 'includes/guard.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['machine_id'])) {
    $machine_id = (int)$_POST['machine_id'];
    $user_id = $_SESSION['user_id'];

    // 1. Semak jika pelajar ini sudah ada sesi aktif di mesin lain
    $check_user = $conn->prepare("SELECT laundry_id FROM laundry WHERE laundry_user_id = ? AND laundry_active_marker = 1");
    $check_user->bind_param("i", $user_id);
    $check_user->execute();
    if ($check_user->get_result()->num_rows > 0) {
        header("Location: board.php?error=already_have_session");
        exit();
    }
    $check_user->close();

    // 2. Mulakan Transaksi Database
    $conn->begin_transaction();

    try {
        // 3. Lock row mesin untuk elak 'race condition' (Double booking)
        $stmt = $conn->prepare("SELECT machine_status, machine_delete FROM machine WHERE machine_id = ? FOR UPDATE");
        $stmt->bind_param("i", $machine_id);
        $stmt->execute();
        $machine = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // 4. Validasi status mesin
        if (!$machine || $machine['machine_status'] !== 'available' || $machine['machine_delete'] !== NULL) {
            throw new Exception("Machine is not available.");
        }

        // 5. Semak jika ada sesi aktif di mesin ini (Double check)
        $stmt = $conn->prepare("SELECT laundry_id FROM laundry WHERE laundry_machine_id = ? AND laundry_active_marker = 1");
        $stmt->bind_param("i", $machine_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception("Machine is already in use.");
        }
        $stmt->close();

        // 6. Masukkan rekod laundry baru (Set masa tamat 45 minit dari sekarang)
        $expected_end = date('Y-m-d H:i:s', strtotime('+45 minutes'));
        $stmt = $conn->prepare("INSERT INTO laundry (laundry_user_id, laundry_machine_id, laundry_start, laundry_expected_end, laundry_status) VALUES (?, ?, NOW(), ?, 'active')");
        $stmt->bind_param("iis", $user_id, $machine_id, $expected_end);
        $stmt->execute();
        $stmt->close();

        // 7. Commit transaksi (Simpan perubahan)
        $conn->commit();
        
        // Redirect ke board dengan mesej berjaya
        header("Location: board.php?msg=claimed");
        exit();

    } catch (Exception $e) {
        // Jika ada ralat, batalkan semua (Rollback)
        $conn->rollback();
        // Redirect ke board dengan mesej gagal
        header("Location: board.php?error=" . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: board.php");
    exit();
}
?>