<?php
// ============================================
// TASK 4: DELETE AN EXISTING OCCURRENCE
// ============================================

session_start();
require_once "db_connection.php";

if (!isset($_SESSION["officer_id"])) {
    header("Location: login.php");
    exit();
}

// Use GET to identify the selected occurrence.
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid occurrence ID.");
}

// Retrieve the selected occurrence before asking for confirmation.
$stmt = $conn->prepare("SELECT * FROM occurrences WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$occurrence = $result->fetch_assoc();
$stmt->close();

if (!$occurrence) {
    die("Occurrence record not found.");
}

$error = "";

// Delete only after the officer confirms using the POST form.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $delete = $conn->prepare("DELETE FROM occurrences WHERE id = ?");
    $delete->bind_param("i", $id);

    if ($delete->execute()) {
        $delete->close();
        header("Location: homepage.php?deleted=1");
        exit();
    } else {
        $error = "The occurrence could not be deleted.";
    }

    $delete->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Occurrence | XYZ Police Post</title>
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

    <main class="main-content narrow-content">
        <section class="panel">
            <h2>Confirm Record Deletion</h2>
            <div class="alert error">
                You are about to permanently delete this occurrence record.
            </div>

            <?php if ($error !== ""): ?>
                <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="record-preview">
                <p><strong>OB Number:</strong> <?php echo htmlspecialchars($occurrence["ob_number"]); ?></p>
                <p><strong>Date:</strong> <?php echo htmlspecialchars($occurrence["occurrence_date"]); ?></p>
                <p><strong>Complainant:</strong> <?php echo htmlspecialchars($occurrence["complainant_name"]); ?></p>
                <p><strong>Incident Type:</strong> <?php echo htmlspecialchars($occurrence["incident_type"]); ?></p>
                <p><strong>Description:</strong> <?php echo htmlspecialchars($occurrence["description"]); ?></p>
            </div>

            <form method="POST" action="delete.php?id=<?php echo (int)$id; ?>">
                <button type="submit" class="btn btn-danger">Yes, Delete Record</button>
                <a class="btn btn-secondary" href="homepage.php">Cancel</a>
            </form>
        </section>
    </main>
</div>
</body>
</html>
