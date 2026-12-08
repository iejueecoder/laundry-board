<?php
// Data masuk: $_POST['machine_id'], $_POST['csrf_token'].
// Table terlibat: machine (SELECT FOR UPDATE, UPDATE), laundry (SELECT).
// Redirect: machines.php with success/error.
require_once __DIR__ . '/../includes/guard.php';
require_admin();
require_once __DIR__ . '/../includes/forms.php';
form_require_post();
$id = form_positive_id($_POST['machine_id'] ?? '');
if ($id === false) form_redirect('machines.php?error=invalid_input');
$started = false;
try {
    require_once __DIR__ . '/../config/db.php';
    $conn->begin_transaction(); $started = true;
    // The same machine lock is used by claim.php; no claim can interleave with deletion.
    $stmt = $conn->prepare('SELECT machine_id FROM machine WHERE machine_id = ? AND machine_delete IS NULL FOR UPDATE');
    $stmt->bind_param('i', $id); $stmt->execute();
    $found = $stmt->get_result()->num_rows === 1; $stmt->close();
    if (!$found) { $conn->rollback(); form_redirect('machines.php?error=not_found'); }
    $stmt = $conn->prepare('SELECT laundry_id FROM laundry WHERE laundry_machine_id = ? AND laundry_active_marker = 1 LIMIT 1');
    $stmt->bind_param('i', $id); $stmt->execute();
    $occupied = $stmt->get_result()->num_rows > 0; $stmt->close();
    if ($occupied) { $conn->rollback(); form_redirect('machines.php?error=active_session'); }
    $stmt = $conn->prepare('UPDATE machine SET machine_delete = NOW(), machine_update = NOW() WHERE machine_id = ? AND machine_delete IS NULL');
    $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
    $conn->commit(); $started = false;
    form_redirect('machines.php?success=deleted');
} catch (mysqli_sql_exception $e) {
    if ($started) { try { $conn->rollback(); } catch (Throwable $ignored) { error_log('Machine delete rollback failed.'); } }
    error_log('Machine delete error: ' . $e->getMessage());
    form_redirect('machines.php?error=system_error');
}
