
<?php
// Data masuk: $_SESSION['user_id']
// Table terlibat: machine, laundry, user
// Response: JSON machine status untuk board.js

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../includes/guard.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$userId = (int) $_SESSION['user_id'];

try {
    require_once __DIR__ . '/../config/db.php';

    // Update overdue laundry sessions.
    $stmt = $conn->prepare("
        UPDATE laundry
        SET laundry_status = 'expired'
        WHERE laundry_status = 'active'
        AND laundry_expected_end < NOW()
    ");

    $stmt->execute();
    $stmt->close();

    // Retrieve machines and ongoing sessions.
    $stmt = $conn->prepare("
        SELECT
            m.machine_id,
            m.machine_label,
            m.machine_status,
            l.laundry_id,
            l.laundry_status AS session_status,
            l.laundry_user_id,
            u.user_fullname AS student_name
        FROM machine m
        LEFT JOIN laundry l
            ON m.machine_id = l.laundry_machine_id
            AND l.laundry_active_marker = 1
        LEFT JOIN `user` u
            ON l.laundry_user_id = u.user_id
        WHERE m.machine_delete IS NULL
        ORDER BY m.machine_label ASC
    ");

    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];

    while ($row = $result->fetch_assoc()) {
        $row['is_owner'] =
            $row['laundry_user_id'] !== null &&
            (int) $row['laundry_user_id'] === $userId;

        unset($row['laundry_user_id']);

        $data[] = $row;
    }

    $stmt->close();
    $conn->close();

    echo json_encode($data, JSON_THROW_ON_ERROR);

} catch (mysqli_sql_exception | JsonException $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'error' => 'Unable to load machine data.'
    ]);
}
