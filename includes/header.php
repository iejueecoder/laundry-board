
<?php
// Data masuk: $_SESSION
// Table terlibat: Tiada
// Redirect: Tiada

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Automatically detect the project base URL.
$projectRoot = str_replace('\\', '/', dirname(__DIR__));
$documentRoot = rtrim(
    str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])),
    '/'
);

$baseUrl = htmlspecialchars(
    substr($projectRoot, strlen($documentRoot)),
    ENT_QUOTES,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kolej Laundry Board</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="nav-links">
        <a href="<?= $baseUrl ?>/index.php" class="brand">
            &#129530; Laundry Board
        </a>

        <?php if (isset($_SESSION['user_id'])): ?>

            <a href="<?= $baseUrl ?>/board.php">Live Board</a>

            <?php if ($_SESSION['user_role'] === 'student'): ?>

                <a href="<?= $baseUrl ?>/history.php">My History</a>
                <a href="<?= $baseUrl ?>/report_issue.php">Report Issue</a>

            <?php elseif ($_SESSION['user_role'] === 'admin'): ?>

                <a href="<?= $baseUrl ?>/admin/dashboard.php">Admin Dashboard</a>

            <?php endif; ?>

        <?php endif; ?>
    </div>

    <div class="user-info">
        <?php if (isset($_SESSION['user_id'])): ?>

            Role: <strong><?= ucfirst($_SESSION['user_role']) ?></strong> |

            <a href="<?= $baseUrl ?>/logout.php" class="btn-logout">Logout</a>

        <?php else: ?>

            <a href="<?= $baseUrl ?>/login.php">Login</a>
            <a href="<?= $baseUrl ?>/register.php">Register</a>

        <?php endif; ?>
    </div>
</nav>

<main class="container">
