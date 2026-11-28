
<?php
// Data masuk: $_POST['machine_id'], $_SESSION['user_id']
// Table terlibat: machine (SELECT FOR UPDATE), laundry (SELECT, INSERT)
// Redirect: Ke board.php (berjaya atau gagal)

require 'config/db.php';
require 'includes/guard.php';

require_login();

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['machine_id'])
) {
    $machine_id = (int) $_POST['machine_id'];
    $user_id = $_SESSION['user_id'];

    // 1. Check whether student already has an active session.
    $check_user = $conn->prepare("
        SELECT laundry_id
        FROM laundry
        WHERE laundry_user_id = ?
          AND laundry_active_marker = 1
    ");

    $check_user->bind_param("i", $user_id);
    $check_user->execute();

    if ($check_user->get_result()->num_rows > 0) {
        $check_user->close();

        header("Location: board.php?error=already_have_session");
        exit();
    }

    $check_user->close();

    // 2. Begin database transaction.
    $conn->begin_transaction();

    try {

        // 3. Lock machine row to prevent double booking.
        $stmt = $conn->prepare("
            SELECT machine_status, machine_delete
            FROM machine
            WHERE machine_id = ?
            FOR UPDATE
        ");

        $stmt->bind_param("i", $machine_id);
        $stmt->execute();

        $machine = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        // 4. Validate machine availability.
        if (
            !$machine ||
            $machine['machine_status'] !== 'available' ||
            $machine['machine_delete'] !== NULL
        ) {
            throw new Exception("Machine is not available.");
        }

        // 5. Check whether the machine is already occupied.
        $stmt = $conn->prepare("
            SELECT laundry_id
            FROM laundry
            WHERE laundry_machine_id = ?
              AND laundry_active_marker = 1
        ");

        $stmt->bind_param("i", $machine_id);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {

            $stmt->close();

            throw new Exception(
                "Machine is already in use."
            );
        }

        $stmt->close();

        // 6. Insert new laundry session.
        // Both start time and expected end time use MySQL.
        // This prevents PHP and MySQL timezone differences.

        $stmt = $conn->prepare("
            INSERT INTO laundry (
                laundry_user_id,
                laundry_machine_id,
                laundry_start,
                laundry_expected_end,
                laundry_status
            )
            VALUES (
                ?,
                ?,
                NOW(),
                DATE_ADD(NOW(), INTERVAL 45 MINUTE),
                'active'
            )
        ");

        $stmt->bind_param(
            "ii",
            $user_id,
            $machine_id
        );

        $stmt->execute();
        $stmt->close();

        // 7. Commit transaction.
        $conn->commit();

        // Redirect after successful claim.
        header("Location: board.php?msg=claimed");
        exit();

    } catch (Exception $e) {

        // Rollback transaction if an error occurs.
        $conn->rollback();

        header(
            "Location: board.php?error=" .
            urlencode($e->getMessage())
        );

        exit();
    }

} else {

    header("Location: board.php");
    exit();
}
