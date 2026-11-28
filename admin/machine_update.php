
<?php
// Data masuk: $_POST['machine_id'], $_POST['machine_status'],
//             $_POST['csrf_token'], $_SESSION['user_id']
// Table terlibat: machine (SELECT, UPDATE)
// Redirect: machines.php jika berjaya, HTTP error jika gagal.

require_once __DIR__ . '/../includes/guard.php';

require_admin();

header('Cache-Control: no-store');

function machine_update_error($code, $message)
{
    http_response_code($code);
    exit($message);
}

// 1. Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Allow: POST');

    machine_update_error(
        405,
        'Method Not Allowed.'
    );
}

// 2. CSRF protection.
$token = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $token)
) {
    machine_update_error(
        403,
        'Invalid security token.'
    );
}

// 3. Validate machine ID.
$rawId = $_POST['machine_id'] ?? '';

$machineId = is_string($rawId)
    ? filter_var(
        $rawId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    )
    : false;

if ($machineId === false) {

    machine_update_error(
        400,
        'Invalid machine ID.'
    );
}

// 4. Validate machine status.
$newStatus = $_POST['machine_status'] ?? '';

$allowedStatuses = [
    'available',
    'out_of_order',
    'maintenance'
];

if (
    !is_string($newStatus) ||
    !in_array($newStatus, $allowedStatuses, true)
) {
    machine_update_error(
        400,
        'Invalid machine status.'
    );
}

mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);

$transactionStarted = false;

try {

    require_once __DIR__ . '/../config/db.php';

    // 5. Begin transaction.
    $conn->begin_transaction();

    $transactionStarted = true;

    // Lock machine row and check soft-delete status.
    $stmt = $conn->prepare("
        SELECT machine_status
        FROM machine
        WHERE machine_id = ?
          AND machine_delete IS NULL
        FOR UPDATE
    ");

    $stmt->bind_param("i", $machineId);
    $stmt->execute();

    $stmt->bind_result($currentStatus);

    $found = $stmt->fetch();

    $stmt->close();

    if (!$found) {

        $conn->rollback();

        machine_update_error(
            404,
            'Machine not found or has been deleted.'
        );
    }

    // 6. Handle unchanged machine status.
    if ($currentStatus === $newStatus) {

        $conn->commit();

        header(
            'Location: machines.php?success=unchanged',
            true,
            303
        );

        exit();
    }

    // 7. Update operational machine status.
    $stmt = $conn->prepare("
        UPDATE machine
        SET
            machine_status = ?,
            machine_update = NOW()
        WHERE machine_id = ?
          AND machine_delete IS NULL
    ");

    $stmt->bind_param(
        "si",
        $newStatus,
        $machineId
    );

    $stmt->execute();

    $updated = $stmt->affected_rows;

    $stmt->close();

    if ($updated !== 1) {

        $conn->rollback();

        machine_update_error(
            409,
            'Machine status could not be updated.'
        );
    }

    // 8. Commit database changes.
    $conn->commit();

    $transactionStarted = false;

    $conn->close();

    // 9. Redirect after successful update.
    header(
        'Location: machines.php?success=updated',
        true,
        303
    );

    exit();

} catch (mysqli_sql_exception $e) {

    if ($transactionStarted) {
        $conn->rollback();
    }

    error_log(
        'Machine update error: ' . $e->getMessage()
    );

    machine_update_error(
        500,
        'Unable to update machine status.'
    );
}
