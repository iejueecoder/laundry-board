<?php
// Data masuk: $_POST['issue_type'], $_POST['machine_id'], $_POST['description']
// Table terlibat: machine (SELECT untuk dropdown), issue (INSERT)
// Redirect: Ke board.php jika berjaya

require 'config/db.php';
require 'includes/guard.php';
require_login();

// Proses borang jika dihantar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $issue_type = $_POST['issue_type'];
    $machine_id = !empty($_POST['machine_id']) ? (int)$_POST['machine_id'] : NULL;
    $description = trim($_POST['description']);
    $user_id = $_SESSION['user_id'];

    if (empty($issue_type) || empty($description)) {
        header("Location: report_issue.php?error=empty_fields");
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO issue (issue_machine_id, issue_user_id, issue_type, issue_description, issue_status) VALUES (?, ?, ?, ?, 'open')");
    $stmt->bind_param("iiss", $machine_id, $user_id, $issue_type, $description);
    
    if ($stmt->execute()) {
        header("Location: board.php?msg=issue_reported");
        exit();
    } else {
        header("Location: report_issue.php?error=system_error");
        exit();
    }
}

// Ambil senarai mesin untuk dropdown
$machines = $conn->query("SELECT machine_id, machine_label FROM machine WHERE machine_delete IS NULL ORDER BY machine_label");

include 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 500px;">
        <h2>Report an Issue</h2>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php 
                    if ($_GET['error'] == 'empty_fields') echo "Please fill in the description and type.";
                    else echo "An error occurred. Please try again.";
                ?>
            </div>
        <?php endif; ?>

        <form action="report_issue.php" method="POST">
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
                <textarea id="description" name="description" rows="4" required placeholder="Describe the issue in detail..." style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 6px; font-family: inherit;"></textarea>
            </div>

            <button type="submit" class="btn-primary">Submit Report</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>