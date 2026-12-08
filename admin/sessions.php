
<?php
// Data masuk: $_SESSION, $_GET['status'], $_GET['sort'].
// Table terlibat: laundry, user, machine (SELECT).
// Redirect: login.php jika guest, HTTP 403 jika bukan admin.

require_once __DIR__ . '/../includes/guard.php';

require_admin();

header('Cache-Control: no-store');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// ==========================================
// 1. GET FILTER AND SORT PARAMETERS
// ==========================================

$status = $_GET['status'] ?? 'all';
$sort = $_GET['sort'] ?? 'newest';

$allowedStatuses = [
    'all',
    'active',
    'completed',
    'force_ended',
    'expired'
];

$allowedSorts = [
    'newest',
    'oldest'
];

// Validate status.
if (
    !is_string($status)
    || !in_array($status, $allowedStatuses, true)
) {
    http_response_code(400);
    exit('Invalid status filter.');
}

// Validate sort.
if (
    !is_string($sort)
    || !in_array($sort, $allowedSorts, true)
) {
    http_response_code(400);
    exit('Invalid sort option.');
}

$sessions = [];
$error = '';


// ==========================================
// 2. RETRIEVE ALL LAUNDRY SESSIONS
// ==========================================

try {

    $sql = "
        SELECT
            l.laundry_id,
            u.user_fullname,
            u.user_email,
            m.machine_label,
            l.laundry_start,
            l.laundry_expected_end,
            l.laundry_end,
            l.laundry_status
        FROM laundry AS l
        INNER JOIN `user` AS u
            ON l.laundry_user_id = u.user_id
        INNER JOIN machine AS m
            ON l.laundry_machine_id = m.machine_id
    ";

    // Optional status filter.
    if ($status !== 'all') {
        $sql .= " WHERE l.laundry_status = ?";
    }

    // Sorting using predefined SQL clauses.
    if ($sort === 'oldest') {

        $sql .= "
            ORDER BY l.laundry_start ASC,
                     l.laundry_id ASC
        ";

    } else {

        $sql .= "
            ORDER BY l.laundry_start DESC,
                     l.laundry_id DESC
        ";

    }

    $stmt = $conn->prepare($sql);

    if ($status !== 'all') {
        $stmt->bind_param("s", $status);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $sessions[] = $row;
    }

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log(
        'Admin sessions error: ' . $e->getMessage()
    );

    http_response_code(500);

    $error = 'Unable to load laundry sessions.';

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

// Escape database values before displaying HTML.
function escape_html($value): string
{
    return htmlspecialchars(
        (string) ($value ?? '-'),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

include __DIR__ . '/../includes/header.php';

?>


<h1>Manage Laundry Sessions</h1>

<?php if (($_GET['success'] ?? '') === 'force_ended'): ?>

    <p style="
        background: #dcfce7;
        color: #15803d;
        padding: 15px;
        border-radius: 6px;
    " role="status">

        Laundry session force-ended successfully.

    </p>

<?php endif; ?>

<p>
    View and monitor all student laundry sessions.
</p>



<!-- ======================================
     FILTER AND SORT
     ====================================== -->

<form method="GET"
      action="sessions.php"
      style="
          background: white;
          padding: 20px;
          border-radius: 8px;
          margin-bottom: 20px;
          display: flex;
          flex-wrap: wrap;
          align-items: center;
          gap: 12px;
      ">

    <label for="status">
        <strong>Status:</strong>
    </label>

    <select name="status"
            id="status"
            style="padding: 10px;">

        <option value="all"
            <?= $status === 'all' ? 'selected' : '' ?>>
            All Statuses
        </option>

        <?php foreach ($statusSettings as $key => $setting): ?>

            <option value="<?= escape_html($key) ?>"
                <?= $status === $key ? 'selected' : '' ?>>

                <?= escape_html($setting['label']) ?>

            </option>

        <?php endforeach; ?>

    </select>

    <label for="sort">
        <strong>Sort by:</strong>
    </label>

    <select name="sort"
            id="sort"
            style="padding: 10px;">

        <option value="newest"
            <?= $sort === 'newest' ? 'selected' : '' ?>>
            Newest First
        </option>

        <option value="oldest"
            <?= $sort === 'oldest' ? 'selected' : '' ?>>
            Oldest First
        </option>

    </select>

    <button type="submit"
            style="
                background: #333;
                color: white;
                border: none;
                padding: 11px 20px;
                border-radius: 4px;
                cursor: pointer;
            ">
        Apply
    </button>

    <a href="sessions.php"
       style="color: #555;">
        Reset
    </a>

</form>


<!-- ======================================
     DISPLAY SESSION RECORDS
     ====================================== -->

<?php if ($error !== ''): ?>

    <p style="color: #b91c1c;" role="alert">

        <?= escape_html($error) ?>

    </p>

<?php elseif (empty($sessions)): ?>

    <div style="
        background: white;
        padding: 30px;
        text-align: center;
        border-radius: 8px;
    ">

        <h3>No Laundry Sessions Found</h3>

        <p style="color: #777;">
            No records match the selected filter.
        </p>

    </div>

<?php else: ?>

    <p>
        Total sessions:
        <strong><?= count($sessions) ?></strong>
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
                    <th style="padding: 12px;">Student</th>
                    <th style="padding: 12px;">Machine</th>
                    <th style="padding: 12px;">Start Time</th>
                    <th style="padding: 12px;">Expected End</th>
                    <th style="padding: 12px;">Actual End</th>
                    <th style="padding: 12px;">Status</th>
                    <th style="padding: 12px;">Action</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($sessions as $session): ?>

                    <?php
                    $display = $statusSettings[
                        $session['laundry_status']
                    ];
                    ?>

                    <tr style="border-bottom: 1px solid #ddd;">

                        <td style="padding: 12px;">

                            #<?= (int) $session['laundry_id'] ?>

                        </td>

                        <td style="padding: 12px;">

                            <strong>
                                <?= escape_html(
                                    $session['user_fullname']
                                ) ?>
                            </strong>

                            <br>

                            <small style="color: #777;">

                                <?= escape_html(
                                    $session['user_email']
                                ) ?>

                            </small>

                        </td>

                        <td style="padding: 12px;">

                            <?= escape_html(
                                $session['machine_label']
                            ) ?>

                        </td>

                        <td style="padding: 12px;">

                            <?= escape_html(
                                $session['laundry_start']
                            ) ?>

                        </td>

                        <td style="padding: 12px;">

                            <?= escape_html(
                                $session['laundry_expected_end']
                            ) ?>

                        </td>

                        <td style="padding: 12px;">

                            <?= escape_html(
                                $session['laundry_end']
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

                                <?= escape_html(
                                    $display['label']
                                ) ?>

                            </span>

                        </td>

                    </tr>

<td style="padding: 12px;">

    <?php if (in_array(
        $session['laundry_status'],
        ['active', 'expired'],
        true
    )): ?>

        <form method="POST"
              action="force_end.php"
              onsubmit="return confirm('Force-end this session?');"
              style="margin: 0;">

            <input type="hidden"
                   name="laundry_id"
                   value="<?= (int) $session['laundry_id'] ?>">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escape_html(
                       $_SESSION['csrf_token']
                   ) ?>">

            <label for="reason-<?= (int) $session['laundry_id'] ?>">
                Reason:
            </label>

            <input type="text"
                   id="reason-<?= (int) $session['laundry_id'] ?>"
                   name="reason"
                   placeholder="Enter reason"
                   maxlength="100"
                   required
                   style="
                       width: 180px;
                       max-width: 100%;
                       padding: 8px;
                       margin: 5px 0;
                   ">

            <button type="submit"
                    style="
                        background: #dc2626;
                        color: white;
                        border: none;
                        padding: 9px 15px;
                        border-radius: 4px;
                        cursor: pointer;
                    ">

                Force End

            </button>

        </form>

    <?php else: ?>

        <span style="color: #777;">
            Closed
        </span>

    <?php endif; ?>

</td>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
