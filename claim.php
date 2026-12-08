<?php
// Data masuk: $_POST['machine_id'], $_POST['csrf_token'], $_SESSION['user_id'], $_SESSION['user_role']
// Table terlibat: user (SELECT FOR UPDATE), machine (SELECT FOR UPDATE), laundry (SELECT, INSERT)
// Redirect: board.php (success/error); HTTP 403/405 bagi permintaan tidak dibenarkan.

require_once __DIR__ . '/includes/guard.php';
require_login();
header('Cache-Control: no-store');

function claim_redirect($key, $value)
{
    header('Location: board.php?' . $key . '=' . rawurlencode($value), true, 303);
    exit();
}

// 1. Only authenticated students may claim a machine.
if (($_SESSION['user_role'] ?? '') !== 'student') {
    http_response_code(403);
    exit('Forbidden: Student access only.');
}

// 2. Only accept POST requests and validate the CSRF token.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method Not Allowed.');
}

$token = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';
if (!is_string($token) || !is_string($sessionToken) ||
    $sessionToken === '' || !hash_equals($sessionToken, $token)) {
    http_response_code(403);
    exit('Invalid security token.');
}

// 3. Validate the machine ID. User ID comes from the authenticated session.
$rawId = $_POST['machine_id'] ?? '';
$machineId = is_string($rawId)
    ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
if ($machineId === false) {
    claim_redirect('error', 'invalid_machine');
}
$userId = (int) $_SESSION['user_id'];
// Release PHP session lock; database locks protect concurrent claims.
session_write_close();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$inTransaction = false;

try {
    require_once __DIR__ . '/config/db.php';
    $conn->begin_transaction();
    $inTransaction = true;

    // 4. Lock the student row first: serialize claims by the same student.
    $stmt = $conn->prepare('SELECT user_id FROM `user` WHERE user_id = ? AND user_role = \'student\' FOR UPDATE');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$student) {
        throw new DomainException('student_not_found');
    }

    // 5. Lock the machine row: serialize claims for the same machine.
    $stmt = $conn->prepare('SELECT machine_status, machine_delete FROM machine WHERE machine_id = ? FOR UPDATE');
    $stmt->bind_param('i', $machineId);
    $stmt->execute();
    $machine = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$machine || $machine['machine_status'] !== 'available' || $machine['machine_delete'] !== null) {
        throw new DomainException('machine_unavailable');
    }

    // 6. Read the current sessions after both locks have been acquired.
    // Active and expired sessions both have laundry_active_marker = 1.
    $stmt = $conn->prepare('SELECT laundry_id FROM laundry WHERE laundry_user_id = ? AND laundry_active_marker = 1 LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $hasSession = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    if ($hasSession) {
        throw new DomainException('already_have_session');
    }

    $stmt = $conn->prepare('SELECT laundry_id FROM laundry WHERE laundry_machine_id = ? AND laundry_active_marker = 1 LIMIT 1');
    $stmt->bind_param('i', $machineId);
    $stmt->execute();
    $occupied = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    if ($occupied) {
        throw new DomainException('machine_in_use');
    }

    // 7. Insert the session. Existing unique machine/active-marker key
    // provides an additional database-level safeguard against double booking.
    $stmt = $conn->prepare("
        INSERT INTO laundry (
            laundry_user_id, laundry_machine_id, laundry_start,
            laundry_expected_end, laundry_status
        ) VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 45 MINUTE), 'active')
    ");
    $stmt->bind_param('ii', $userId, $machineId);
    $stmt->execute();
    $stmt->close();

    // 8. Commit before returning a success message.
    $conn->commit();
    $inTransaction = false;
    claim_redirect('msg', 'claimed');

} catch (DomainException $e) {
    if ($inTransaction) {
        $conn->rollback();
    }
    claim_redirect('error', $e->getMessage());

} catch (Throwable $e) {
    if ($inTransaction) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            error_log('Claim rollback failed: ' . $rollbackError->getMessage());
        }
    }
    // Never expose database exception details in the URL or browser.
    error_log('Claim machine error: ' . $e->getMessage());
    claim_redirect('error', 'system_error');
}
