<?php
// ============================================
// TASK 2 AND TASK 4: OFFICER DASHBOARD
// Retrieve and process occurrence records.
// ============================================

session_start();
require_once "db_connection.php";

// Only authenticated officers may access this page.
if (!isset($_SESSION["officer_id"])) {
    header("Location: login.php");
    exit();
}

$officer_name = $_SESSION["full_name"] ?? "Officer";

// Incident types required by the assessment.
$incident_types = [
    "Theft",
    "Assault",
    "Fraud",
    "Traffic Accident",
    "Missing Person",
    "Burglary"
];

// Retrieve all occurrence records from MySQL.
$sql = "SELECT id, ob_number, occurrence_date, occurrence_time,
               complainant_name, incident_type, description
        FROM occurrences
        ORDER BY id DESC";

$result = $conn->query($sql);

// Store all retrieved records in a PHP array.
$occurrences = [];
while ($row = $result->fetch_assoc()) {
    $occurrences[] = $row;
}

// Calculate the total number of occurrence records.
$total_occurrences = count($occurrences);

// Initialize each incident type to zero.
$incident_counts = array_fill_keys($incident_types, 0);

// Count the number of records for each incident type.
foreach ($occurrences as $occurrence) {
    $type = $occurrence["incident_type"];

    // Include an unexpected type safely if one exists in the database.
    if (!array_key_exists($type, $incident_counts)) {
        $incident_counts[$type] = 0;
    }

    $incident_counts[$type]++;
}

// Identify the most common incident type.
// More than one type may share the highest count.
$most_common = "No incidents recorded";
$highest_count = 0;

if ($total_occurrences > 0) {
    $highest_count = max($incident_counts);
    $most_common_types = [];

    foreach ($incident_counts as $type => $count) {
        if ($count === $highest_count) {
            $most_common_types[] = $type;
        }
    }

    $most_common = implode(", ", $most_common_types);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | XYZ Police Post</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="page-shell">
    <header class="topbar">
        <div>
            <h1>XYZ POLICE POST</h1>
            <p>Occurrence Book Management System</p>
        </div>
        <nav>
            <a href="homepage.php">Dashboard</a>
            <a href="record_occurrence.php">Record Occurrences</a>
            <a class="nav-logout" href="logout.php">Logout</a>
        </nav>
    </header>

    <main class="main-content">
        <section class="welcome-panel">
            <div>
                <p class="eyebrow">OFFICER DASHBOARD</p>
                <h2>Welcome, <?php echo htmlspecialchars($officer_name); ?></h2>
                <p>Manage and review occurrence records for XYZ Police Post.</p>
            </div>
            <a class="btn" href="record_occurrence.php">+ Record Occurrences</a>
        </section>

        <section class="stats-grid">
            <div class="stat-card">
                <span class="stat-label">Total Occurrences</span>
                <strong><?php echo $total_occurrences; ?></strong>
            </div>
            <div class="stat-card">
                <span class="stat-label">Most Common Incident</span>
                <strong class="stat-text"><?php echo htmlspecialchars($most_common); ?></strong>
                <?php if ($total_occurrences > 0): ?>
                    <small><?php echo $highest_count; ?> record(s)</small>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>Occurrences by Incident Type</h2>
                    <p class="muted">Number of records in each category.</p>
                </div>
            </div>

            <div class="incident-grid">
                <?php foreach ($incident_counts as $type => $count): ?>
                    <div class="incident-count">
                        <span><?php echo htmlspecialchars($type); ?></span>
                        <strong><?php echo $count; ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>All Occurrence Records</h2>
                    <p class="muted">Records retrieved from the occurrences table.</p>
                </div>
                <a class="btn btn-small" href="record_occurrence.php">Add Records</a>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>OB Number</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Complainant</th>
                            <th>Incident Type</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($occurrences)): ?>
                        <?php foreach ($occurrences as $occurrence): ?>
                            <tr>
                                <td><?php echo (int)$occurrence["id"]; ?></td>
                                <td><?php echo htmlspecialchars($occurrence["ob_number"]); ?></td>
                                <td><?php echo htmlspecialchars($occurrence["occurrence_date"]); ?></td>
                                <td><?php echo htmlspecialchars(substr($occurrence["occurrence_time"], 0, 5)); ?></td>
                                <td><?php echo htmlspecialchars($occurrence["complainant_name"]); ?></td>
                                <td><?php echo htmlspecialchars($occurrence["incident_type"]); ?></td>
                                <td class="description-cell"><?php echo htmlspecialchars($occurrence["description"]); ?></td>
                                <td class="actions">
                                    <a href="edit.php?id=<?php echo (int)$occurrence["id"]; ?>">Edit</a>
                                    <a class="delete-link" href="delete.php?id=<?php echo (int)$occurrence["id"]; ?>">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty-state">
                                No occurrence records have been entered yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer class="footer">
        &copy; 2026 XYZ Police Post - Occurrence Book Management System
    </footer>
</div>
</body>
</html>
