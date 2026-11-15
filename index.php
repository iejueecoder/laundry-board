<?php
// Data masuk: none (test sahaja)
// Table terlibat: machine (SELECT untuk test)
// Redirect: none

require 'config/db.php';

echo "<h1>Laundry Board — Connection Test</h1>";

// Test 1: Connection
echo "<p>✅ Database connection: OK</p>";

// Test 2: Table wujud?
$result = $conn->query("SHOW TABLES");
if ($result) {
    echo "<p>✅ Tables in database:</p><ul>";
    while ($row = $result->fetch_array()) {
        echo "<li>" . htmlspecialchars($row[0]) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>❌ Error: " . $conn->error . "</p>";
}

// Test 3: Baca seed data
$result = $conn->query("SELECT machine_label, machine_status FROM machine");
if ($result && $result->num_rows > 0) {
    echo "<p>✅ Machines seeded (" . $result->num_rows . " rows):</p><ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>" . htmlspecialchars($row['machine_label'])
           . " — " . htmlspecialchars($row['machine_status']) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>⚠️ No machines found. Run schema.sql first.</p>";
}

$conn->close();
?>