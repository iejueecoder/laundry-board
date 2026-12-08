
<?php
// Data masuk: $_SESSION['user_id'], $_SESSION['user_role']
// Table terlibat: machine, laundry (SELECT)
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

$machines = [];
$error = '';

try {

    require_once __DIR__ . '/../config/db.php';

    // Retrieve all non-deleted machines.
    $stmt = $conn->prepare("
        SELECT
            m.machine_id,
            m.machine_label,
            m.machine_status,
            m.machine_update,
            l.laundry_status AS session_status
        FROM machine AS m

        LEFT JOIN laundry AS l
            ON m.machine_id = l.laundry_machine_id
            AND l.laundry_active_marker = 1

        WHERE m.machine_delete IS NULL

        ORDER BY m.machine_id ASC
    ");

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $machines[] = $row;
    }

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log(
        'Manage machines error: ' . $e->getMessage()
    );

    http_response_code(500);

    $error = 'Unable to load machine records.';
}

// Machine status display settings.
$statusSettings = [

    'available' => [
        'label' => 'Available',
        'color' => '#15803d',
        'background' => '#dcfce7'
    ],

    'out_of_order' => [
        'label' => 'Out of Order',
        'color' => '#b91c1c',
        'background' => '#fee2e2'
    ],

    'maintenance' => [
        'label' => 'Maintenance',
        'color' => '#a16207',
        'background' => '#fef3c7'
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

<h1>Manage Machines</h1>

<p>
    Add, edit, update and soft-delete laundry machine records.
</p>

<p>
    <a href="dashboard.php">
        &larr; Back to Admin Dashboard
    </a>
</p>

<!-- Operation feedback (fixed messages; no raw URL content). -->
<?php
$successMessages = ['created'=>'Machine added successfully.', 'updated'=>'Machine details updated successfully.', 'unchanged'=>'No changes were needed.', 'deleted'=>'Machine removed successfully. Historical records are retained.'];
$errorMessages = ['invalid_input'=>'Invalid machine ID, label or status.', 'duplicate_label'=>'This machine label already exists, including removed records.', 'not_found'=>'Machine not found or already removed.', 'active_session'=>'Cannot delete a machine with an active or overdue session.', 'system_error'=>'Unable to complete the operation. Please try again.'];
$successKey = $_GET['success'] ?? '';
$errorKey = $_GET['error'] ?? '';
if (is_string($errorKey) && isset($errorMessages[$errorKey])): ?>
    <div class="alert alert-error" role="alert" data-toast="error"><?= escape_html($errorMessages[$errorKey]) ?></div>
<?php elseif (is_string($successKey) && isset($successMessages[$successKey])): ?>
    <div class="alert alert-success" role="status" data-toast="success"><?= escape_html($successMessages[$successKey]) ?></div>
<?php endif; ?>

<section class="machine-add-panel">
    <h2>Add Machine</h2>
    <form method="POST" action="machine_create.php">
        <input type="hidden" name="csrf_token" value="<?= escape_html($_SESSION['csrf_token']) ?>">
        <label for="new-label">Machine Label</label>
        <input id="new-label" type="text" name="machine_label" maxlength="100" required placeholder="e.g. Machine 7">
        <label for="new-status">Operational Status</label>
        <select id="new-status" name="machine_status" required>
            <?php foreach ($statusSettings as $key => $setting): ?>
                <option value="<?= escape_html($key) ?>"><?= escape_html($setting['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-claim" type="submit">Add Machine</button>
    </form>
</section>

<!-- MACHINE RECORDS -->

<?php if ($error !== ''): ?>

    <p role="alert" style="color: #b91c1c;">

        <?= escape_html($error) ?>

    </p>

<?php elseif (empty($machines)): ?>

    <div style="
        background: white;
        padding: 30px;
        text-align: center;
        border-radius: 8px;
    ">

        <h3>No Machines Found</h3>

    </div>

<?php else: ?>

    <p>
        Total machines:
        <strong><?= count($machines) ?></strong>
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
                    <th style="padding: 12px;">
                        Machine ID
                    </th>

                    <th style="padding: 12px;">
                        Machine
                    </th>

                    <th style="padding: 12px;">
                        Operational Status
                    </th>

                    <th style="padding: 12px;">
                        Session Status
                    </th>

                    <th style="padding: 12px;">
                        Last Updated
                    </th>

                    <th style="padding: 12px;">
                        Action
                    </th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($machines as $machine): ?>

                    <?php
                    $display = $statusSettings[
                        $machine['machine_status']
                    ];
                    ?>

                    <tr style="
                        border-bottom: 1px solid #ddd;
                    ">

                        <td style="padding: 12px;">

                            #<?= (int) $machine['machine_id'] ?>

                        </td>

                        <td style="padding: 12px;">

                            <strong>
                                <?= escape_html(
                                    $machine['machine_label']
                                ) ?>
                            </strong>

                        </td>

                        <td style="padding: 12px;">

                            <span style="
                                display: inline-block;
                                padding: 6px 12px;
                                border-radius: 15px;
                                font-weight: bold;
                                font-size: 13px;
                                color: <?= $display['color'] ?>;
                                background: <?= $display['background'] ?>;
                            ">

                                <?= escape_html(
                                    $display['label']
                                ) ?>

                            </span>

                        </td>

                        <td style="padding: 12px;">

                            <?php if (
                                $machine['session_status'] === 'active'
                            ): ?>

                                <span style="color: #1d4ed8;">
                                    In Use
                                </span>

                            <?php elseif (
                                $machine['session_status'] === 'expired'
                            ): ?>

                                <span style="color: #b91c1c;">
                                    Overdue
                                </span>

                            <?php else: ?>

                                <span style="color: #777;">
                                    No Active Session
                                </span>

                            <?php endif; ?>

                        </td>

                        <td style="padding: 12px;">

                            <?= escape_html(
                                $machine['machine_update']
                            ) ?>

                        </td>

                        <td style="padding: 12px;">

                            <form method="POST"
                                  action="machine_update.php"
                                  onsubmit="return confirm('Update machine details?');"
                                  style="margin: 0;">

                                <input type="hidden"
                                       name="machine_id"
                                       value="<?= (int) $machine['machine_id'] ?>">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= escape_html(
                                           $_SESSION['csrf_token']
                                       ) ?>">

                                <label for="label-<?= (int) $machine['machine_id'] ?>">Machine Label:</label>
                                <input id="label-<?= (int) $machine['machine_id'] ?>" class="machine-label-input" type="text" name="machine_label" maxlength="100" required value="<?= escape_html($machine['machine_label']) ?>">
                                <label for="status-<?= (int) $machine['machine_id'] ?>">
                                    New Status:
                                </label>

                                <select
                                    id="status-<?= (int) $machine['machine_id'] ?>"
                                    name="machine_status"
                                    required
                                    style="
                                        padding: 8px;
                                        width: 100%;
                                        margin: 5px 0;
                                    ">

                                    <?php foreach (
                                        $statusSettings as $key => $setting
                                    ): ?>

                                        <option
                                            value="<?= escape_html($key) ?>"
                                            <?= $machine['machine_status'] === $key
                                                ? 'selected' : '' ?>>

                                            <?= escape_html(
                                                $setting['label']
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <button type="submit"
                                        style="
                                            background: #2563eb;
                                            color: white;
                                            border: none;
                                            padding: 9px 15px;
                                            border-radius: 4px;
                                            cursor: pointer;
                                        ">

                                    Save Changes

                                </button>

                            </form>
                            <form method="POST" action="machine_delete.php" onsubmit="return confirm('Remove this machine? Its historical records will be retained.');">
                                <input type="hidden" name="machine_id" value="<?= (int) $machine['machine_id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= escape_html($_SESSION['csrf_token']) ?>">
                                <button type="submit" class="btn btn-end">Delete Machine</button>
                            </form>
                            <?php if (in_array($machine['session_status'], ['active','expired'], true)): ?>
                                <small>Active or overdue sessions block deletion.</small>
                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
