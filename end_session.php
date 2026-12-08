
<?php

// Data masuk: $_POST['laundry_id'], $_POST['csrf_token'],
//             $_SESSION['user_id'], $_SESSION['user_role']
// Table terlibat: laundry (SELECT, UPDATE)
// Redirect: board.php jika berjaya, HTTP error jika gagal.

require_once __DIR__ . '/includes/guard.php';

header('Cache-Control: no-store');

require_login();

function end_session_error($code, $message)
{
    http_response_code($code);
    exit($message);
}

// 1. Student sahaja dibenarkan menggunakan handler ini.
if (($_SESSION['user_role'] ?? '') !== 'student') {
    end_session_error(403, 'Forbidden: Student access only.');
}

// 2. Hanya terima POST request.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    end_session_error(405, 'Method Not Allowed.');
}

// 3. CSRF protection.
$token = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $token)
) {
    end_session_error(403, 'Invalid security token.');
}

// 4. Validate laundry ID.
$rawId = $_POST['laundry_id'] ?? '';

$laundryId = is_string($rawId)
    ? filter_var(
        $rawId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    )
    : false;

if ($laundryId === false) {
    end_session_error(400, 'Invalid laundry ID.');
}

// User ID diambil daripada session, bukan daripada POST.
$userId = (int) $_SESSION['user_id'];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once __DIR__ . '/config/db.php';

    // 5. Check session existence, ownership and status.
    $stmt = $conn->prepare("
        SELECT laundry_user_id, laundry_status
        FROM laundry
        WHERE laundry_id = ?
    ");

    $stmt->bind_param("i", $laundryId);
    $stmt->execute();
    $stmt->bind_result($ownerId, $currentStatus);

    $found = $stmt->fetch();
    $stmt->close();

    if (!$found) {
        end_session_error(404, 'Laundry session not found.');
    }

    // 6. Prevent students from ending another user's session.
    if ((int) $ownerId !== $userId) {
        end_session_error(403, 'You do not own this session.');
    }

    // Only active or expired sessions can be ended.
    if (!in_array($currentStatus, ['active', 'expired'], true)) {
        end_session_error(409, 'This session is already closed.');
    }

    // 7. Update session using prepared statement.
    // Ownership and status are checked again in UPDATE
    // to prevent concurrent requests changing a closed session.
    $stmt = $conn->prepare("
        UPDATE laundry
        SET
            laundry_status = 'completed',
            laundry_end = NOW(),
            laundry_ended_by_user_id = ?,
            laundry_end_reason = NULL
        WHERE laundry_id = ?
          AND laundry_user_id = ?
          AND laundry_status IN ('active', 'expired')
    ");

    $stmt->bind_param(
        "iii",
        $userId,
        $laundryId,
        $userId
    );

    $stmt->execute();

    $updated = $stmt->affected_rows;

    $stmt->close();
    $conn->close();

    if ($updated !== 1) {
        end_session_error(409, 'Session could not be updated.');
    }

    // 8. Redirect after successful update.
    header('Location: board.php?success=session_ended', true, 303);
    exit();

} catch (mysqli_sql_exception $e) {
    error_log('End session error: ' . $e->getMessage());

    end_session_error(
        500,
        'Unable to end the laundry session. Please try again.'
    );
}
