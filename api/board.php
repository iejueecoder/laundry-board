<?php
header('Content-Type: application/json');

require '../includes/guard.php';
require_login();
require '../config/db.php';

$conn->query("UPDATE laundry SET laundry_status = 'expired' WHERE laundry_status = 'active' AND laundry_expected_end < NOW()");

$query = "
    SELECT 
        m.machine_id, 
        m.machine_label, 
        m.machine_status, 
        l.laundry_id, 
        l.laundry_status AS session_status,
        u.user_fullname AS student_name /* Tukar dekat sini */
    FROM machine m
    LEFT JOIN laundry l ON m.machine_id = l.laundry_machine_id AND l.laundry_active_marker = 1
    LEFT JOIN `user` u ON l.laundry_user_id = u.user_id
    WHERE m.machine_delete IS NULL
    ORDER BY m.machine_label ASC
";

$result = $conn->query($query);

if (!$result) {
    echo json_encode(["error" => $conn->error]);
    exit();
}

$data = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
}

echo json_encode($data);
$conn->close();
?>