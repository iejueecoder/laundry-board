
<?php
// Data masuk: $_SESSION['user_id'], $_SESSION['user_role'].
// Table terlibat: machine, laundry, issue (SELECT COUNT).
// Redirect: login.php jika guest, HTTP 403 jika bukan admin.

require_once __DIR__ . '/../includes/guard.php';

require_admin();

header('Cache-Control: no-store');

require_once __DIR__ . '/../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// ==========================================
// 1. INITIALIZE DASHBOARD STATISTICS
// ==========================================

$stats = [
    'total_machines' => 0,
    'available_machines' => 0,
    'active_sessions' => 0,
    'overdue_sessions' => 0,
    'open_issues' => 0,
    'in_progress_issues' => 0
];

$error = '';


// ==========================================
// 2. RETRIEVE AGGREGATE STATISTICS
// ==========================================

try {

    $sql = "
        SELECT

            (
                SELECT COUNT(*)
                FROM machine
                WHERE machine_delete IS NULL
            ) AS total_machines,

            (
                SELECT COUNT(*)
                FROM machine AS m
                WHERE m.machine_delete IS NULL
                AND m.machine_status = 'available'
                AND NOT EXISTS (
                    SELECT 1
                    FROM laundry AS l
                    WHERE l.laundry_machine_id = m.machine_id
                    AND l.laundry_status IN ('active', 'expired')
                )
            ) AS available_machines,

            (
                SELECT COUNT(*)
                FROM laundry
                WHERE laundry_status = 'active'
            ) AS active_sessions,

            (
                SELECT COUNT(*)
                FROM laundry
                WHERE laundry_status = 'expired'
            ) AS overdue_sessions,

            (
                SELECT COUNT(*)
                FROM issue
                WHERE issue_status = 'open'
            ) AS open_issues,

            (
                SELECT COUNT(*)
                FROM issue
                WHERE issue_status = 'in_progress'
            ) AS in_progress_issues
    ";

    $stmt = $conn->prepare($sql);

    $stmt->execute();

    $result = $stmt->get_result();

    $stats = $result->fetch_assoc();

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log(
        'Admin dashboard error: ' . $e->getMessage()
    );

    http_response_code(500);

    $error = 'Unable to load dashboard statistics.';

}


// ==========================================
// 3. DASHBOARD CARD SETTINGS
// ==========================================

$cards = [

    [
        'key' => 'total_machines',
        'label' => 'Total Machines',
        'icon' => '🧺',
        'color' => '#333333',
        'link' => '../board.php'
    ],

    [
        'key' => 'available_machines',
        'label' => 'Available Machines',
        'icon' => '✅',
        'color' => '#15803d',
        'link' => '../board.php'
    ],

    [
        'key' => 'active_sessions',
        'label' => 'Active Sessions',
        'icon' => '⏳',
        'color' => '#1d4ed8',
        'link' => 'sessions.php?status=active'
    ],

    [
        'key' => 'overdue_sessions',
        'label' => 'Overdue Sessions',
        'icon' => '⚠️',
        'color' => '#a16207',
        'link' => 'sessions.php?status=expired'
    ],

    [
        'key' => 'open_issues',
        'label' => 'Open Issues',
        'icon' => '🔧',
        'color' => '#b91c1c',
        'link' => 'issues.php?status=open'
    ],

    [
        'key' => 'in_progress_issues',
        'label' => 'Issues In Progress',
        'icon' => '📋',
        'color' => '#7e22ce',
        'link' => 'issues.php?status=in_progress'
    ]

];

include __DIR__ . '/../includes/header.php';

?>

<h1>Admin Dashboard</h1>

<p>
    Welcome, Administrator.
    Monitor the laundry room system.
</p>

<?php if ($error !== ''): ?>

    <p style="color: #b91c1c;" role="alert">

        <?= htmlspecialchars(
            $error,
            ENT_QUOTES,
            'UTF-8'
        ) ?>

    </p>

<?php else: ?>

    <!-- ==================================
         STATISTICS CARDS
         ================================== -->

    <section
        id="dashboard-stats"
        aria-label="Dashboard statistics"
        style="
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%, 250px), 1fr));
            gap: 20px;
            margin-top: 25px;
        ">

        <?php foreach ($cards as $card): ?>

            <article style="
                background: white;
                padding: 25px;
                border-radius: 10px;
                text-align: center;
                border-top: 5px solid <?= $card['color'] ?>;
                box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            ">

                <div style="font-size: 35px;"
                     aria-hidden="true">

                    <?= $card['icon'] ?>

                </div>

                <h2 style="
                    font-size: 18px;
                    color: #555;
                ">

                    <?= $card['label'] ?>

                </h2>

                <p style="
                    font-size: 42px;
                    font-weight: bold;
                    color: <?= $card['color'] ?>;
                    margin: 15px 0;
                ">

                    <?= (int) $stats[$card['key']] ?>

                </p>

                <a href="<?= htmlspecialchars(
                    $card['link'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                   style="
                       color: #555;
                       font-size: 14px;
                   ">

                    View Details

                </a>

            </article>

        <?php endforeach; ?>

    </section>

<?php endif; ?>


<!-- ======================================
     QUICK NAVIGATION
     ====================================== -->

<section style="margin-top: 35px;">

    <h2>Quick Actions</h2>
<a href="machines.php"
   style="
       display: inline-block;
       background: #2563eb;
       color: white;
       padding: 12px 20px;
       border-radius: 6px;
       text-decoration: none;
       margin: 5px;
       font-weight: bold;
   ">
    Manage Machines
</a>
    <div style="
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
    ">

        <a href="../board.php"
           style="
               background: #333;
               color: white;
               text-decoration: none;
               padding: 14px 20px;
               border-radius: 6px;
           ">

            View Live Board

        </a>

        <a href="sessions.php"
           style="
               background: #333;
               color: white;
               text-decoration: none;
               padding: 14px 20px;
               border-radius: 6px;
           ">

            Manage Sessions

        </a>

        <a href="issues.php"
           style="
               background: #333;
               color: white;
               text-decoration: none;
               padding: 14px 20px;
               border-radius: 6px;
           ">

            Manage Issues

        </a>

    </div>

</section>

<p style="
    margin-top: 25px;
    color: #777;
    font-size: 14px;
">

    Statistics are retrieved from the database
    whenever this page is loaded.

</p>

<?php include __DIR__ . '/../includes/footer.php'; ?>
