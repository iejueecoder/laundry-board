
<?php
// Data masuk: $_SESSION['user_id'], $_SESSION['user_role'].
// Table terlibat: machine (SELECT), laundry (SELECT, UPDATE).
// Redirect: login.php jika pengguna belum login.

require_once __DIR__ . '/includes/guard.php';

require_login();

header('Cache-Control: no-store');

require_once __DIR__ . '/config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$machines = [];
$error = '';

try {

    // ==========================================
    // 1. UPDATE OVERDUE LAUNDRY SESSIONS
    // ==========================================

    $activeStatus = 'active';
    $expiredStatus = 'expired';

    $stmt = $conn->prepare(
        "UPDATE laundry
         SET laundry_status = ?
         WHERE laundry_status = ?
         AND laundry_expected_end < NOW()"
    );

    $stmt->bind_param(
        "ss",
        $expiredStatus,
        $activeStatus
    );

    $stmt->execute();
    $stmt->close();


    // ==========================================
    // 2. RETRIEVE MACHINES AND CURRENT SESSIONS
    // ==========================================

    $sql = "
        SELECT
            m.machine_id,
            m.machine_label,
            m.machine_status,
            l.laundry_id,
            l.laundry_user_id,
            l.laundry_start,
            l.laundry_expected_end,
            l.laundry_status
        FROM machine AS m
        LEFT JOIN laundry AS l
            ON m.machine_id = l.laundry_machine_id
            AND l.laundry_status IN (?, ?)
        WHERE m.machine_delete IS NULL
        ORDER BY m.machine_id ASC
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ss",
        $activeStatus,
        $expiredStatus
    );

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $machines[] = $row;
    }

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log('Live board error: ' . $e->getMessage());

    http_response_code(500);

    $error = 'Unable to load machine information.';

}


// ==========================================
// 3. CALCULATE DISPLAY STATUS
// ==========================================

function get_machine_display_status(array $machine): array
{
    if ($machine['machine_status'] === 'out_of_order') {
        return [
            'label' => 'Out of Order',
            'color' => '#b91c1c',
            'background' => '#fee2e2'
        ];
    }

    if ($machine['machine_status'] === 'maintenance') {
        return [
            'label' => 'Maintenance',
            'color' => '#7e22ce',
            'background' => '#f3e8ff'
        ];
    }

    if ($machine['laundry_status'] === 'expired') {
        return [
            'label' => 'Overdue',
            'color' => '#a16207',
            'background' => '#fef3c7'
        ];
    }

    if ($machine['laundry_status'] === 'active') {
        return [
            'label' => 'In Use',
            'color' => '#1d4ed8',
            'background' => '#dbeafe'
        ];
    }

    return [
        'label' => 'Available',
        'color' => '#15803d',
        'background' => '#dcfce7'
    ];
}

include __DIR__ . '/includes/header.php';

?>

<h1>Live Machine Board</h1>

<p>
    Check the current availability of washing machines.
</p>

<?php if ($error !== ''): ?>

    <p style="color: #b91c1c;" role="alert">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </p>

<?php elseif (empty($machines)): ?>

    <p>No machines are currently available for display.</p>

<?php else: ?>

    <div id="machine-board"
         style="
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%, 250px), 1fr));
            gap: 20px;
            margin-top: 25px;
         ">

        <?php foreach ($machines as $machine): ?>

            <?php
            $status = get_machine_display_status($machine);

            $isOwnSession =
                $machine['laundry_id'] !== null
                && (int) $machine['laundry_user_id']
                   === (int) $_SESSION['user_id'];
            ?>

            <article
                id="machine-<?= (int) $machine['machine_id'] ?>"
                style="
                    background: white;
                    border-radius: 10px;
                    padding: 24px;
                    text-align: center;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
                ">

                <div style="font-size: 45px;"
                     aria-hidden="true">
                    🧺
                </div>

                <h2>
                    <?= htmlspecialchars(
                        $machine['machine_label'],
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>
                </h2>

                <span class="machine-status"
                      style="
                        display: inline-block;
                        padding: 8px 16px;
                        border-radius: 20px;
                        font-weight: bold;
                        color: <?= $status['color'] ?>;
                        background: <?= $status['background'] ?>;
                      ">

                    <?= $status['label'] ?>

                </span>

                <?php if ($machine['laundry_id'] !== null): ?>

                    <p>
                        <strong>Expected End:</strong>
                        <br>

                        <?= htmlspecialchars(
                            $machine['laundry_expected_end'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <?php if ($isOwnSession): ?>

                        <p style="color: #1d4ed8;">
                            Your laundry session
                        </p>

                    <?php endif; ?>

                    <?php if (
                        $machine['laundry_status'] === 'expired'
                    ): ?>

                        <p style="color: #a16207;">
                            This session is overdue.
                        </p>

                    <?php endif; ?>

                <?php elseif (
                    $machine['machine_status'] === 'available'
                ): ?>

                    <p style="color: #15803d;">
                        Ready to use
                    </p>

                <?php else: ?>

                    <p style="color: #777;">
                        Currently unavailable
                    </p>

                <?php endif; ?>

            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<p style="margin-top: 25px; color: #777; font-size: 14px;">
    Refresh this page to view the latest machine status.
</p>

<?php include __DIR__ . '/includes/footer.php'; ?>
; ?>