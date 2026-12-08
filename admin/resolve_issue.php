
<?php
// Data masuk: $_POST['issue_id'], $_POST['issue_status'],
//             $_POST['resolution_notes'], $_POST['csrf_token'],
//             $_SESSION['user_id']
// Table terlibat: issue (SELECT, UPDATE)
// Redirect: issues.php jika berjaya, HTTP error jika gagal.

require_once __DIR__ . '/../includes/guard.php';

require_admin();

header('Cache-Control: no-store');

function resolve_issue_error($code, $message)
{
    http_response_code($code);
    exit($message);
}

// 1. Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Allow: POST');

    resolve_issue_error(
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
    resolve_issue_error(
        403,
        'Invalid security token.'
    );
}

// 3. Validate issue ID.
$rawId = $_POST['issue_id'] ?? '';

$issueId = is_string($rawId)
    ? filter_var(
        $rawId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    )
    : false;

if ($issueId === false) {

    resolve_issue_error(
        400,
        'Invalid issue ID.'
    );
}

// 4. Validate selected status.
$newStatus = $_POST['issue_status'] ?? '';

$allowedStatuses = [
    'resolved',
    'dismissed'
];

if (
    !is_string($newStatus) ||
    !in_array($newStatus, $allowedStatuses, true)
) {
    resolve_issue_error(
        400,
        'Invalid issue status.'
    );
}

// 5. Validate resolution notes.
$rawNotes = $_POST['resolution_notes'] ?? '';

if (!is_string($rawNotes)) {

    resolve_issue_error(
        400,
        'Invalid resolution notes.'
    );
}

$notes = trim($rawNotes);

if ($notes === '') {

    resolve_issue_error(
        400,
        'Resolution notes are required.'
    );
}

if (!preg_match('/\A.{1,2000}\z/us', $notes)) {

    resolve_issue_error(
        400,
        'Resolution notes must contain 1 to 2000 characters.'
    );
}

// Admin ID is taken from the authenticated session.
$adminId = (int) $_SESSION['user_id'];

mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);

try {

    require_once __DIR__ . '/../config/db.php';

    // 6. Check whether the issue exists.
    $stmt = $conn->prepare("
        SELECT issue_status
        FROM issue
        WHERE issue_id = ?
    ");

    $stmt->bind_param("i", $issueId);
    $stmt->execute();

    $stmt->bind_result($currentStatus);

    $found = $stmt->fetch();

    $stmt->close();

    if (!$found) {

        resolve_issue_error(
            404,
            'Issue report not found.'
        );
    }

    // Only unresolved issues can be updated.
    if (!in_array(
        $currentStatus,
        ['open', 'in_progress'],
        true
    )) {
        resolve_issue_error(
            409,
            'This issue is already closed.'
        );
    }

    // 7. Update issue status and resolution details.
    // Recheck status to prevent concurrent updates.
    $stmt = $conn->prepare("
        UPDATE issue
        SET
            issue_status = ?,
            issue_resolved_by_user_id = ?,
            issue_resolved_at = NOW(),
            issue_resolution_notes = ?,
            issue_update = NOW()
        WHERE issue_id = ?
          AND issue_status IN ('open', 'in_progress')
    ");

    $stmt->bind_param(
        "sisi",
        $newStatus,
        $adminId,
        $notes,
        $issueId
    );

    $stmt->execute();

    $updated = $stmt->affected_rows;

    $stmt->close();
    $conn->close();

    if ($updated !== 1) {

        resolve_issue_error(
            409,
            'Issue could not be updated.'
        );
    }

    // 8. Redirect after successful update.
    header(
        'Location: issues.php?success=' . $newStatus,
        true,
        303
    );

    exit();

} catch (mysqli_sql_exception $e) {

    error_log(
        'Resolve issue error: ' . $e->getMessage()
    );

    resolve_issue_error(
        500,
        'Unable to update issue report.'
    );
}
