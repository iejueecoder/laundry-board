<?php
// Data masuk: $_POST['issue_type'], $_POST['machine_id'], $_POST['description']
// Table terlibat: machine (SELECT untuk dropdown), issue (INSERT)
// Redirect: Ke board.php jika berjaya

require_once __DIR__ . '/includes/guard.php';
require_login();
if (($_SESSION['user_role'] ?? '') !== 'student') { http_response_code(403); exit('Forbidden: Student access only.'); }
require_once __DIR__ . '/includes/forms.php';
header('Cache-Control: no-store');
form_token();
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    form_require_post();
    $issue_type = $_POST['issue_type'] ?? '';
    $rawMachine = $_POST['machine_id'] ?? '';
    $machine_id = $rawMachine === '' ? null : form_positive_id($rawMachine);
    $description = form_text($_POST['description'] ?? '', 10000);
    $user_id = (int)$_SESSION['user_id'];
    if (!in_array($issue_type, ['faulty_machine','unattended_machine','other'], true) || $machine_id === false || $description === false) {
        form_redirect('report_issue.php?error=invalid_input');
    }
    $started = false;
    try {
        $conn->begin_transaction(); $started = true;
        if ($machine_id !== null) {
            $stmt = $conn->prepare('SELECT machine_id FROM machine WHERE machine_id = ? AND machine_delete IS NULL FOR UPDATE');
            $stmt->bind_param('i', $machine_id); $stmt->execute();
            $found = $stmt->get_result()->num_rows === 1; $stmt->close();
            if (!$found) { $conn->rollback(); form_redirect('report_issue.php?error=invalid_machine'); }
        }
        $stmt = $conn->prepare("INSERT INTO issue (issue_machine_id, issue_user_id, issue_type, issue_description, issue_status) VALUES (?, ?, ?, ?, 'open')");
        $stmt->bind_param('iiss', $machine_id, $user_id, $issue_type, $description);
        $stmt->execute(); $stmt->close(); $conn->commit(); $started = false;
        form_redirect('board.php?msg=issue_reported');
    } catch (mysqli_sql_exception $e) {
        if ($started) { try { $conn->rollback(); } catch (Throwable $ignored) { error_log('Issue rollback failed.'); } }
        error_log('Report issue error: ' . $e->getMessage());
        form_redirect('report_issue.php?error=system_error');
    }
}
try {
    $stmt = $conn->prepare('SELECT machine_id, machine_label FROM machine WHERE machine_delete IS NULL ORDER BY machine_id');
    $stmt->execute(); $machines = $stmt->get_result(); $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log('Issue form error: ' . $e->getMessage()); http_response_code(500); exit('Unable to load machines.');
}

include 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 500px;">
        <h2>Report an Issue</h2>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php 
                    if ($_GET['error'] == 'invalid_input') echo 'Choose a valid issue type and enter a description (up to 10,000 characters).';
                    elseif ($_GET['error'] == 'invalid_machine') echo 'Machine not found or removed.';
                    elseif ($_GET['error'] == 'empty_fields') echo "Please fill in the description and type.";
                    else echo "An error occurred. Please try again.";
                ?>
            </div>
        <?php endif; ?>

        <form action="report_issue.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= form_escape(form_token()) ?>">
            <div class="form-group">
                <label for="issue_type">Issue Type</label>
                <select name="issue_type" id="issue_type" required style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 6px;">
                    <option value="">-- Select Type --</option>
                    <option value="faulty_machine">Faulty Machine</option>
                    <option value="unattended_machine">Unattended Machine</option>
                    <option value="other">Other Issue</option>
                </select>
            </div>

            <div class="form-group">
                <label for="machine_id">Machine (Optional)</label>
                <select name="machine_id" id="machine_id" style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 6px;">
                    <option value="">-- General Issue (No Machine) --</option>
                    <?php while($row = $machines->fetch_assoc()): ?>
                        <option value="<?php echo $row['machine_id']; ?>">
                            <?php echo htmlspecialchars($row['machine_label']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" maxlength="10000" rows="4" required placeholder="Describe the issue in detail..." style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 6px; font-family: inherit;"></textarea>
            </div>

            <button type="submit" class="btn-primary">Submit Report</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>