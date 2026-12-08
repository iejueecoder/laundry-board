
<?php
// Data masuk: $_POST['laundry_id'], $_POST['reason'],
//             $_POST['csrf_token'], $_SESSION['user_id']
// Table terlibat: laundry (SELECT, UPDATE)
// Redirect: sessions.php jika berjaya, HTTP error jika gagal.

require_once __DIR__ . '/../includes/guard.php';

require_admin();

header('Cache-Control: no-store');

function force_end_error($code, $message)
{
    http_response_code($code);
    exit($message);
}

// 1. Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    force_end_error(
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
    force_end_error(
        403,
        'Invalid security token.'
    );
}

// 3. Validate laundry ID.
$rawId = $_POST['laundry_id'] ?? '';

$laundryId = is_string($rawId)
    ? filter_var(
        $rawId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    )
    : false;

if ($laundryId === false) {
    force_end_error(
        400,
        'Invalid laundry ID.'
    );
}

// 4. Validate termination reason.
$rawReason = $_POST['reason'] ?? '';

if (!is_string($rawReason)) {
    force_end_error(
        400,
        'Invalid termination reason.'
    );
}

$reason = trim($rawReason);

if ($reason === '') {
    force_end_error(
        400,
        'Termination reason is required.'
    );
}

// Database final: laundry_end_reason VARCHAR(100).
if (!preg_match('/\A.{1,100}\z/us', $reason)) {
    force_end_error(
        400,
        'Reason must contain 1 to 100 characters.'
    );
}

// Admin ID must come from authenticated session.
$adminId = (int) $_SESSION['user_id'];

mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);

try {

    require_once __DIR__ . '/../config/db.php';

    // 5. Check whether the laundry session exists.
    $stmt = $conn->prepare("
        SELECT laundry_status
        FROM laundry
        WHERE laundry_id = ?
    ");

    $stmt->bind_param("i", $laundryId);
    $stmt->execute();

    $stmt->bind_result($currentStatus);

    $found = $stmt->fetch();

    $stmt->close();

    if (!$found) {
        force_end_error(
            404,
            'Laundry session not found.'
        );
    }

    // Only active or expired sessions can be force-ended.
    if (!in_array(
        $currentStatus,
        ['active', 'expired'],
        true
    )) {
        force_end_error(
            409,
            'This session is already closed.'
        );
    }

    // 6. Force-end the laundry session.
    // Recheck status to prevent concurrent updates.
    $stmt = $conn->prepare("
        UPDATE laundry
        SET
            laundry_status = 'force_ended',
            laundry_end = NOW(),
            laundry_ended_by_user_id = ?,
            laundry_end_reason = ?
        WHERE laundry_id = ?
          AND laundry_status IN ('active', 'expired')
    ");

    $stmt->bind_param(
        "isi",
        $adminId,
        $reason,
        $laundryId
    );

    $stmt->execute();

    $updated = $stmt->affected_rows;

    $stmt->close();
    $conn->close();

    if ($updated !== 1) {
        force_end_error(
            409,
            'Session could not be updated.'
        );
    }

    // 7. Redirect after successful force end.
    header(
        'Location: sessions.php?success=force_ended',
        true,
        303
    );

    exit();

} catch (mysqli_sql_exception $e) {

    error_log(
        'Force end error: ' . $e->getMessage()
    );

    force_end_error(
        500,
        'Unable to force-end the session.'
    );
}
