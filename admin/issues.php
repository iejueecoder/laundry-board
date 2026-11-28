
<?php
// Data masuk: $_SESSION, $_GET['status'], $_GET['type'], $_GET['sort'].
// Table terlibat: issue, user, machine, laundry (SELECT).
// Redirect: login.php jika guest, HTTP 403 jika bukan admin.

require_once __DIR__ . '/../includes/guard.php';

require_admin();

header('Cache-Control: no-store');

require_once __DIR__ . '/../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// ==========================================
// 1. GET FILTER AND SORT PARAMETERS
// ==========================================

$status = $_GET['status'] ?? 'all';
$type = $_GET['type'] ?? 'all';
$sort = $_GET['sort'] ?? 'newest';

$allowedStatuses = [
    'all',
    'open',
    'in_progress',
    'resolved',
    'dismissed'
];

$allowedTypes = [
    'all',
    'faulty_machine',
    'unattended_machine',
    'other'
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

// Validate issue type.
if (
    !is_string($type)
    || !in_array($type, $allowedTypes, true)
) {
    http_response_code(400);
    exit('Invalid issue type.');
}

// Validate sorting.
if (
    !is_string($sort)
    || !in_array($sort, $allowedSorts, true)
) {
    http_response_code(400);
    exit('Invalid sort option.');
}

$issues = [];
$error = '';


// ==========================================
// 2. RETRIEVE ALL ISSUE REPORTS
// ==========================================

try {

    $sql = "
        SELECT
            i.issue_id,
            i.issue_type,
            i.issue_description,
            i.issue_status,
            i.issue_create,
            u.user_fullname,
            u.user_email,
            m.machine_label,
            l.laundry_id,
            l.laundry_status
        FROM issue AS i
        INNER JOIN `user` AS u
            ON i.issue_user_id = u.user_id
        LEFT JOIN laundry AS l
            ON i.issue_session_id = l.laundry_id
        LEFT JOIN machine AS m
            ON m.machine_id = COALESCE(
                i.issue_machine_id,
                l.laundry_machine_id
            )
        WHERE 1 = 1
    ";

    // Apply optional filters.
    if ($status !== 'all') {
        $sql .= " AND i.issue_status = ?";
    }

    if ($type !== 'all') {
        $sql .= " AND i.issue_type = ?";
    }

    // Sorting using predefined SQL clauses.
    if ($sort === 'oldest') {

        $sql .= "
            ORDER BY i.issue_create ASC,
                     i.issue_id ASC
        ";

    } else {

        $sql .= "
            ORDER BY i.issue_create DESC,
                     i.issue_id DESC
        ";

    }

    $stmt = $conn->prepare($sql);

    // Bind parameters according to selected filters.
    if ($status !== 'all' && $type !== 'all') {

        $stmt->bind_param("ss", $status, $type);

    } elseif ($status !== 'all') {

        $stmt->bind_param("s", $status);

    } elseif ($type !== 'all') {

        $stmt->bind_param("s", $type);

    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $issues[] = $row;
    }

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log(
        'Admin issues error: ' . $e->getMessage()
    );

    http_response_code(500);

    $error = 'Unable to load issue reports.';

}


// ==========================================
// 3. DISPLAY SETTINGS
// ==========================================

$typeLabels = [
    'faulty_machine' => 'Faulty Machine',
    'unattended_machine' => 'Unattended Machine',
    'other' => 'Other'
];

$statusSettings = [

    'open' => [
        'label' => 'Open',
        'color' => '#b91c1c',
        'background' => '#fee2e2'
    ],

    'in_progress' => [
        'label' => 'In Progress',
        'color' => '#1d4ed8',
        'background' => '#dbeafe'
    ],

    'resolved' => [
        'label' => 'Resolved',
        'color' => '#15803d',
        'background' => '#dcfce7'
    ],

    'dismissed' => [
        'label' => 'Dismissed',
        'color' => '#6b7280',
        'background' => '#e5e7eb'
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

<h1>Manage Issue Reports</h1>

<p>
    View and monitor all issues reported by students.
</p>


<!-- ======================================
     FILTER AND SORT
     ====================================== -->

<form method="GET"
      action="issues.php"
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

    <label for="type">
        <strong>Issue Type:</strong>
    </label>

    <select name="type"
            id="type"
            style="padding: 10px;">

        <option value="all"
            <?= $type === 'all' ? 'selected' : '' ?>>
            All Types
        </option>

        <?php foreach ($typeLabels as $key => $label): ?>

            <option value="<?= escape_html($key) ?>"
                <?= $type === $key ? 'selected' : '' ?>>

                <?= escape_html($label) ?>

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

    <a href="issues.php"
       style="color: #555;">
        Reset
    </a>

</form>


<!-- ======================================
     DISPLAY ISSUE REPORTS
     ====================================== -->

<?php if ($error !== ''): ?>

    <p style="color: #b91c1c;" role="alert">

        <?= escape_html($error) ?>

    </p>

<?php elseif (empty($issues)): ?>

    <div style="
        background: white;
        padding: 30px;
        text-align: center;
        border-radius: 8px;
    ">

        <h3>No Issue Reports Found</h3>

        <p style="color: #777;">
            No reports match the selected filters.
        </p>

    </div>

<?php else: ?>

    <p>
        Total issues:
        <strong><?= count($issues) ?></strong>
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
                    <th style="padding: 12px;">Issue ID</th>
                    <th style="padding: 12px;">Reported By</th>
                    <th style="padding: 12px;">Machine</th>
                    <th style="padding: 12px;">Session</th>
                    <th style="padding: 12px;">Issue Type</th>
                    <th style="padding: 12px;">Description</th>
                    <th style="padding: 12px;">Reported At</th>
                    <th style="padding: 12px;">Status</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($issues as $issue): ?>

                    <?php
                    $display = $statusSettings[
                        $issue['issue_status']
                    ];
                    ?>

                    <tr style="border-bottom: 1px solid #ddd;">

                        <td style="padding: 12px;">

                            #<?= (int) $issue['issue_id'] ?>

                        </td>

                        <td style="padding: 12px;">

                            <strong>
                                <?= escape_html(
                                    $issue['user_fullname']
                                ) ?>
                            </strong>

                            <br>

                            <small style="color: #777;">

                                <?= escape_html(
                                    $issue['user_email']
                                ) ?>

                            </small>

                        </td>

                        <td style="padding: 12px;">

                            <?= escape_html(
                                $issue['machine_label'] ?? '-'
                            ) ?>

                        </td>

                        <td style="padding: 12px;">

                            <?php if ($issue['laundry_id'] !== null): ?>

                                #<?= (int) $issue['laundry_id'] ?>

                                <br>

                                <small>

                                    <?= escape_html(
                                        $issue['laundry_status']
                                    ) ?>

                                </small>

                            <?php else: ?>

                                -

                            <?php endif; ?>

                        </td>

                        <td style="padding: 12px;">

                            <?= escape_html(
                                $typeLabels[$issue['issue_type']]
                            ) ?>

                        </td>

                        <td style="
                            padding: 12px;
                            min-width: 150px;
                            overflow-wrap: anywhere;
                        ">

                            <?= nl2br(escape_html(
                                $issue['issue_description']
                            )) ?>

                        </td>

                        <td style="padding: 12px;">

                            <?= escape_html(
                                $issue['issue_create']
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

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
