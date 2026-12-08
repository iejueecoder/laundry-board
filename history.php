
<?php
// Data masuk: $_SESSION['user_id'], $_GET['status'].
// Table terlibat: laundry (SELECT), machine (SELECT).
// Redirect: login.php jika belum login, HTTP 403 jika bukan student.

require_once __DIR__ . '/includes/guard.php';

require_login();

header('Cache-Control: no-store');

// Only students can access personal laundry history.
if (($_SESSION['user_role'] ?? '') !== 'student') {
    http_response_code(403);
    exit('403 Forbidden - Student access only.');
}

require_once __DIR__ . '/config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// ==========================================
// 1. GET CURRENT USER AND STATUS FILTER
// ==========================================

$userId = (int) $_SESSION['user_id'];

$status = $_GET['status'] ?? 'all';

$allowedStatuses = [
    'all',
    'active',
    'completed',
    'force_ended',
    'expired'
];

// Server-side validation.
if (
    !is_string($status)
    || !in_array($status, $allowedStatuses, true)
) {
    http_response_code(400);
    exit('Invalid status filter.');
}

$histories = [];
$error = '';


// ==========================================
// 2. RETRIEVE STUDENT LAUNDRY HISTORY
// ==========================================

try {

    $sql = "
        SELECT
            l.laundry_id,
            m.machine_label,
            l.laundry_start,
            l.laundry_expected_end,
            l.laundry_end,
            l.laundry_status
        FROM laundry AS l
        INNER JOIN machine AS m
            ON l.laundry_machine_id = m.machine_id
        WHERE l.laundry_user_id = ?
    ";

    // Apply optional status filter.
    if ($status !== 'all') {
        $sql .= " AND l.laundry_status = ?";
    }

    // Display newest records first.
    $sql .= "
        ORDER BY l.laundry_start DESC,
                 l.laundry_id DESC
    ";

    $stmt = $conn->prepare($sql);

    if ($status === 'all') {

        $stmt->bind_param("i", $userId);

    } else {

        $stmt->bind_param(
            "is",
            $userId,
            $status
        );

    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $histories[] = $row;
    }

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log(
        'Laundry history error: ' . $e->getMessage()
    );

    http_response_code(500);

    $error = 'Unable to load laundry history.';

}


// ==========================================
// 3. STATUS DISPLAY SETTINGS
// ==========================================

$statusSettings = [

    'active' => [
        'label' => 'Active',
        'color' => '#1d4ed8',
        'background' => '#dbeafe'
    ],

    'completed' => [
        'label' => 'Completed',
        'color' => '#15803d',
        'background' => '#dcfce7'
    ],

    'force_ended' => [
        'label' => 'Force Ended',
        'color' => '#b91c1c',
        'background' => '#fee2e2'
    ],

    'expired' => [
        'label' => 'Expired',
        'color' => '#a16207',
        'background' => '#fef3c7'
    ]

];

include __DIR__ . '/includes/header.php';

?>

<h1>My Laundry History</h1>

<p>View and filter your previous laundry sessions.</p>


<!-- ======================================
     STATUS FILTER
     ====================================== -->

<form method="GET"
      action="history.php"
      style="
          background: white;
          padding: 20px;
          border-radius: 8px;
          margin-bottom: 20px;
      ">

    <label for="status">
        <strong>Filter by Status:</strong>
    </label>

    <select name="status"
            id="status"
            style="
                padding: 10px;
                margin: 10px;
                border: 1px solid #ccc;
                border-radius: 4px;
            ">

        <option value="all"
            <?= $status === 'all' ? 'selected' : '' ?>>
            All Statuses
        </option>

        <?php foreach ($statusSettings as $key => $setting): ?>

            <option value="<?= $key ?>"
                <?= $status === $key ? 'selected' : '' ?>>

                <?= $setting['label'] ?>

            </option>

        <?php endforeach; ?>

    </select>

    <button type="submit"
            style="
                background: #333;
                color: white;
                border: none;
                border-radius: 4px;
                padding: 11px 20px;
                cursor: pointer;
            ">
        Filter
    </button>

    <a href="history.php"
       style="margin-left: 10px; color: #555;">
        Reset
    </a>

</form>


<!-- ======================================
     DISPLAY LAUNDRY HISTORY
     ====================================== -->

<?php if ($error !== ''): ?>

    <p style="color: #b91c1c;" role="alert">

        <?= htmlspecialchars(
            $error,
            ENT_QUOTES,
            'UTF-8'
        ) ?>

    </p>

<?php elseif (empty($histories)): ?>

    <div style="
        background: white;
        padding: 30px;
        border-radius: 8px;
        text-align: center;
    ">

        <h3>No Laundry Records Found</h3>

        <p style="color: #777;">
            No laundry sessions match your selection.
        </p>

    </div>

<?php else: ?>

    <p>
        Total records:
        <strong><?= count($histories) ?></strong>
    </p>

    <div style="overflow-x: auto;">

        <table style="
            width: 100%;
            border-collapse: collapse;
            background: white;
            text-align: left;
        ">

            <thead style="
                background: #333;
                color: white;
            ">

                <tr>
                    <th style="padding: 12px;">Session ID</th>
                    <th style="padding: 12px;">Machine</th>
                    <th style="padding: 12px;">Start Time</th>
                    <th style="padding: 12px;">Expected End</th>
                    <th style="padding: 12px;">Actual End</th>
                    <th style="padding: 12px;">Status</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($histories as $history): ?>

                    <?php
                    $display = $statusSettings[
                        $history['laundry_status']
                    ];
                    ?>

                    <tr style="border-bottom: 1px solid #ddd;">

                        <td style="padding: 12px;">

                            #<?= (int) $history['laundry_id'] ?>

                        </td>

                        <td style="padding: 12px;">

                            <?= htmlspecialchars(
                                $history['machine_label'],
                                ENT_QUOTES | ENT_SUBSTITUTE,
                                'UTF-8'
                            ) ?>

                        </td>

                        <td style="padding: 12px;">

                            <?= htmlspecialchars(
                                $history['laundry_start'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </td>

                        <td style="padding: 12px;">

                            <?= htmlspecialchars(
                                $history['laundry_expected_end'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </td>

                        <td style="padding: 12px;">

                            <?= htmlspecialchars(
                                $history['laundry_end'] ?? '-',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </td>

                        <td style="padding: 12px;">

                            <span style="
                                display: inline-block;
                                padding: 6px 12px;
                                border-radius: 15px;
                                font-size: 13px;
                                font-weight: bold;
                                color: <?= $display['color'] ?>;
                                background: <?= $display['background'] ?>;
                            ">

                                <?= $display['label'] ?>

                            </span>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
