<?php
// Data masuk: $_POST['machine_id'], $_POST['machine_label'], $_POST['machine_status'], $_POST['csrf_token'].
// Table terlibat: machine (SELECT FOR UPDATE, UPDATE).
// Redirect: machines.php with success/error.
require_once __DIR__ . '/../includes/guard.php';
require_admin();
require_once __DIR__ . '/../includes/forms.php';
form_require_post();
$id = form_positive_id($_POST['machine_id'] ?? '');
$label = form_text($_POST['machine_label'] ?? '', 100);
$status = $_POST['machine_status'] ?? '';
if ($id === false || $label === false || !in_array($status, ['available','out_of_order','maintenance'], true)) {
    form_redirect('machines.php?error=invalid_input');
}
$started = false;
try {
    require_once __DIR__ . '/../config/db.php';
    $conn->begin_transaction(); $started = true;
    $stmt = $conn->prepare('SELECT machine_label, machine_status FROM machine WHERE machine_id = ? AND machine_delete IS NULL FOR UPDATE');
    $stmt->bind_param('i', $id); $stmt->execute();
    $old = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$old) { $conn->rollback(); form_redirect('machines.php?error=not_found'); }
    if ($old['machine_label'] === $label && $old['machine_status'] === $status) {
        $conn->commit(); form_redirect('machines.php?success=unchanged');
    }
    $stmt = $conn->prepare('UPDATE machine SET machine_label = ?, machine_status = ?, machine_update = NOW() WHERE machine_id = ? AND machine_delete IS NULL');
    $stmt->bind_param('ssi', $label, $status, $id);
    $stmt->execute(); $stmt->close();
    $conn->commit(); $started = false;
    form_redirect('machines.php?success=updated');
} catch (mysqli_sql_exception $e) {
    if ($started) { try { $conn->rollback(); } catch (Throwable $ignored) { error_log('Machine update rollback failed.'); } }
    if ((int)$e->getCode() === 1062) form_redirect('machines.php?error=duplicate_label');
    error_log('Machine update error: ' . $e->getMessage());
    form_redirect('machines.php?error=system_error');
}
