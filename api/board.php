
<?php
// Data masuk: $_SESSION['user_id'], $_SESSION['user_role']
// Table terlibat: machine, laundry, user
// Response: JSON machine status atau HTTP error.

require_once __DIR__ . '/../includes/guard.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

// Return JSON instead of HTML redirect for API requests.
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);

    echo json_encode([
        'error' => 'Authentication required.'
    ]);

    exit();
}

require_login();

$userId = (int) $_SESSION['user_id'];
$isStudent = ($_SESSION['user_role'] ?? '') === 'student';

// Release session lock before database operations.
session_write_close();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once __DIR__ . '/../config/db.php';

    // 1. Update overdue sessions.
    $stmt = $conn->prepare("
        UPDATE laundry
        SET laundry_status = 'expired'
        WHERE laundry_status = 'active'
          AND laundry_expected_end < NOW()
    ");

    $stmt->execute();
    $stmt->close();

    // 2. Retrieve machines and occupied sessions.
    $stmt = $conn->prepare("
        SELECT
            m.machine_id,
            m.machine_label,
            m.machine_status,
            l.laundry_id,
            l.laundry_status AS session_status,
            u.user_fullname AS student_name,

            CASE
                WHEN l.laundry_user_id = ?
                THEN 1
                ELSE 0
            END AS is_owner

        FROM machine m

        LEFT JOIN laundry l
            ON m.machine_id = l.laundry_machine_id
            AND l.laundry_active_marker = 1

        LEFT JOIN `user` u
            ON l.laundry_user_id = u.user_id

        WHERE m.machine_delete IS NULL

        ORDER BY m.machine_label ASC
    ");

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $result = $stmt->get_result();
    $data = [];

    // 3. Determine whether the current student owns the session.
    while ($row = $result->fetch_assoc()) {

        $row['is_owner'] =
            $isStudent && (int) $row['is_owner'] === 1;

        $data[] = $row;
    }

    $stmt->close();
    $conn->close();

    echo json_encode(
        $data,
        JSON_INVALID_UTF8_SUBSTITUTE
    );

} catch (mysqli_sql_exception $e) {

    error_log('Board API error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'error' => 'Unable to load machine data.'
    ]);
}
