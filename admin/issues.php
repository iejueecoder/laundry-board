
<?php
// Data masuk: $_SESSION, $_GET['status'],
//             $_GET['type'], $_GET['sort']
// Table terlibat: issue, user, machine, laundry (SELECT)
// Redirect: login.php jika guest, HTTP 403 jika bukan admin.

require_once __DIR__ . '/../includes/guard.php';

require_admin();

header('Cache-Control: no-store');

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);

// 1. Filter and sort parameters.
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

if (
    !is_string($status) ||
    !in_array($status, $allowedStatuses, true)
) {
    http_response_code(400);
    exit('Invalid status filter.');
}

if (
    !is_string($type) ||
    !in_array($type, $allowedTypes, true)
) {
    http_response_code(400);
    exit('Invalid issue type.');
}

if (
    !is_string($sort) ||
    !in_array($sort, $allowedSorts, true)
) {
    http_response_code(400);
    exit('Invalid sort option.');
}

$issues = [];
$error = '';

// 2. Retrieve issue reports.
try {

    require_once __DIR__ . '/../config/db.php';

    $sql = "
        SELECT
            i.issue_id,
            i.issue_type,
            i.issue_description,
            i.issue_status,
            i.issue_create,
            i.issue_resolved_by_user_id,
            i.issue_resolved_at,
            i.issue_resolution_notes,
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

    if ($status !== 'all') {
        $sql .= " AND i.issue_status = ?";
    }

    if ($type !== 'all') {
        $sql .= " AND i.issue_type = ?";
    }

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

// 3. Display settings.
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

<style>
    .issue-table {
        width: 100%;
        border-collapse: collapse;
        background: white;
        text-align: left;
    }

    .issue-table th,
    .issue-table td {
        padding: 12px;
        vertical-align: top;
        border-bottom: 1px solid #ddd;
    }

    .issue-table th {
        background: #333;
        color: white;
    }

    .issue-action {
        min-width: 220px;
    }

    .issue-action select,
    .issue-action textarea {
        width: 100%;
        box-sizing: border-box;
        padding: 8px;
        margin: 5px 0 10px;
        font-family: inherit;
    }

    .issue-action button {
        background: #2563eb;
        color: white;
        border: none;
        padding: 10px 15px;
        border-radius: 5px;
        cursor: pointer;
    }

    .issue-status {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 15px;
        font-size: 13px;
        font-weight: bold;
    }
</style>

<h1>Manage Issue Reports</h1>

<p>
    View and manage all issues reported by students.
</p>

<p>
    <a href="dashboard.php">
        &larr; Back to Admin Dashboard
    </a>
</p>

<!-- Success messages -->

<?php if (($_GET['success'] ?? '') === 'resolved'): ?>

    <p role="status" style="
        background: #dcfce7;
        color: #15803d;
        padding: 15px;
        border-radius: 6px;
    ">
        Issue resolved successfully.
    </p>

<?php elseif (
    ($_GET['success'] ?? '') === 'dismissed'
): ?>

    <p role="status" style="
        background: #e5e7eb;
        color: #374151;
        padding: 15px;
        border-radius: 6px;
    ">
        Issue dismissed successfully.
    </p>

<?php endif; ?>

<!-- Filter and sort -->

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

    <select name="status" id="status">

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

    <select name="type" id="type">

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

    <select name="sort" id="sort">

        <option value="newest"
            <?= $sort === 'newest' ? 'selected' : '' ?>>
            Newest First
        </option>

        <option value="oldest"
            <?= $sort === 'oldest' ? 'selected' : '' ?>>
            Oldest First
        </option>

    </select>

    <button type="submit" style="
        background: #333;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 4px;
        cursor: pointer;
    ">
        Apply
    </button>

    <a href="issues.php">Reset</a>

</form>

<!-- Display issue reports -->

<?php if ($error !== ''): ?>

    <p role="alert" style="color: #b91c1c;">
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

        <p>No reports match the selected filters.</p>

    </div>

<?php else: ?>

    <p>
        Total issues:
        <strong><?= count($issues) ?></strong>
    </p>

    <div style="overflow-x: auto;">

        <table class="issue-table">

            <thead>
                <tr>
                    <th>Issue ID</th>
                    <th>Reported By</th>
                    <th>Machine</th>
                    <th>Session</th>
                    <th>Issue Type</th>
                    <th>Description</th>
                    <th>Reported At</th>
                    <th>Status</th>
                    <th>Action / Resolution</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($issues as $issue): ?>

                <?php
                $issueId = (int) $issue['issue_id'];

                $display = $statusSettings[
                    $issue['issue_status']
                ];
                ?>

                <tr>

                    <td>
                        #<?= $issueId ?>
                    </td>

                    <td>
                        <strong>
                            <?= escape_html(
                                $issue['user_fullname']
                            ) ?>
                        </strong>

                        <br>

                        <small>
                            <?= escape_html(
                                $issue['user_email']
                            ) ?>
                        </small>
                    </td>

                    <td>
                        <?= escape_html(
                            $issue['machine_label']
                        ) ?>
                    </td>

                    <td>

                        <?php if (
                            $issue['laundry_id'] !== null
                        ): ?>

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

                    <td>
                        <?= escape_html(
                            $typeLabels[$issue['issue_type']]
                        ) ?>
                    </td>

                    <td style="
                        min-width: 150px;
                        overflow-wrap: anywhere;
                    ">

                        <?= nl2br(escape_html(
                            $issue['issue_description']
                        )) ?>

                    </td>

                    <td>
                        <?= escape_html(
                            $issue['issue_create']
                        ) ?>
                    </td>

                    <td>

                        <span class="issue-status" style="
                            color: <?= $display['color'] ?>;
                            background: <?= $display['background'] ?>;
                        ">

                            <?= escape_html(
                                $display['label']
                            ) ?>

                        </span>

                    </td>

                    <td class="issue-action">

                        <?php if (in_array(
                            $issue['issue_status'],
                            ['open', 'in_progress'],
                            true
                        )): ?>

                            <form method="POST"
                                  action="resolve_issue.php"
                                  onsubmit="return confirm('Update this issue?');"
                                  style="margin: 0;">

                                <input type="hidden"
                                       name="issue_id"
                                       value="<?= $issueId ?>">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= escape_html(
                                           $_SESSION['csrf_token']
                                       ) ?>">

                                <label for="issue-status-<?= $issueId ?>">
                                    New Status:
                                </label>

                                <select
                                    id="issue-status-<?= $issueId ?>"
                                    name="issue_status"
                                    required>

                                    <option value="resolved">
                                        Resolved
                                    </option>

                                    <option value="dismissed">
                                        Dismissed
                                    </option>

                                </select>

                                <label for="notes-<?= $issueId ?>">
                                    Resolution Notes:
                                </label>

                                <textarea
                                    id="notes-<?= $issueId ?>"
                                    name="resolution_notes"
                                    rows="3"
                                    maxlength="2000"
                                    placeholder="Enter resolution notes"
                                    required></textarea>

                                <button type="submit">
                                    Update Issue
                                </button>

                            </form>

                        <?php else: ?>

                            <strong>Closed</strong>

                            <p>
                                Admin ID:
                                <?= escape_html(
                                    $issue['issue_resolved_by_user_id']
                                ) ?>
                            </p>

                            <p>
                                Closed At:
                                <?= escape_html(
                                    $issue['issue_resolved_at']
                                ) ?>
                            </p>

                            <p style="overflow-wrap: anywhere;">

                                <strong>Notes:</strong>

                                <?= nl2br(escape_html(
                                    $issue['issue_resolution_notes']
                                )) ?>

                            </p>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
