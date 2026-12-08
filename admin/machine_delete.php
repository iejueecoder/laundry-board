<?php
// Data masuk: $_POST['machine_id']
// Table terlibat: machine (UPDATE soft-delete), laundry (SELECT semak sesi aktif)
// Redirect: Ke admin/machines.php (bukan fail ni, sebab ni adalah handler)

require '../includes/guard.php';
require_admin();
require '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['machine_id'])) {
    $machine_id = (int)$_POST['machine_id'];

    // 1. Semak jika ada sesi aktif atau expired pada mesin ini
    $check_stmt = $conn->prepare("SELECT laundry_id FROM laundry WHERE laundry_machine_id = ? AND laundry_active_marker = 1");
    $check_stmt->bind_param("i", $machine_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        // Tak boleh delete jika ada sesi aktif
        header("Location: /laundry-board/admin/machines.php?error=active_session");
        exit();
    }
    $check_stmt->close();

    // 2. Jika tiada sesi aktif, buat soft-delete (UPDATE machine_delete)
    $stmt = $conn->prepare("UPDATE machine SET machine_delete = NOW() WHERE machine_id = ?");
    $stmt->bind_param("i", $machine_id);
    
    if ($stmt->execute()) {
        header("Location: /laundry-board/admin/machines.php?msg=deleted");
    } else {
        header("Location: /laundry-board/admin/machines.php?error=system_error");
    }
    $stmt->close();
} else {
    // Jika bukan POST, tendang balik ke page machines
    header("Location: /laundry-board/admin/machines.php");
}
exit();
?>