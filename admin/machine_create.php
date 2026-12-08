<?php
// Data masuk: $_POST['machine_label'], $_POST['machine_status'], $_POST['csrf_token'].
// Table terlibat: machine (INSERT).
// Redirect: machines.php with success/error.
require_once __DIR__ . '/../includes/guard.php';
require_admin();
require_once __DIR__ . '/../includes/forms.php';
form_require_post();
$label = form_text($_POST['machine_label'] ?? '', 100);
$status = $_POST['machine_status'] ?? '';
if ($label === false || !in_array($status, ['available','out_of_order','maintenance'], true)) {
    form_redirect('machines.php?error=invalid_input');
}
try {
    require_once __DIR__ . '/../config/db.php';
    $stmt = $conn->prepare('INSERT INTO machine (machine_label, machine_status) VALUES (?, ?)');
    $stmt->bind_param('ss', $label, $status);
    $stmt->execute();
    $stmt->close();
    form_redirect('machines.php?success=created');
} catch (mysqli_sql_exception $e) {
    if ((int)$e->getCode() === 1062) form_redirect('machines.php?error=duplicate_label');
    error_log('Machine create error: ' . $e->getMessage());
    form_redirect('machines.php?error=system_error');
}
