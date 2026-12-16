<?php
// ============================================
// TASK 3: RECORD THREE OCCURRENCES
// ============================================

session_start();
require_once "db_connection.php";

// Protect this page from unauthenticated access.
if (!isset($_SESSION["officer_id"])) {
    header("Location: login.php");
    exit();
}

// Incident types supplied in the assessment.
$incident_types = [
    "Theft",
    "Assault",
    "Fraud",
    "Traffic Accident",
    "Missing Person",
    "Burglary"
];

$errors = [];
$success = "";

// Process the three records submitted by the officer.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $records = $_POST["occurrences"] ?? [];

    if (!is_array($records) || count($records) !== 3) {
        $errors[] = "Please submit exactly three occurrence records.";
    } else {
        // Prepare one INSERT statement and reuse it for all three records.
        $stmt = $conn->prepare(
            "INSERT INTO occurrences
             (ob_number, occurrence_date, occurrence_time,
              complainant_name, incident_type, description)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        // Use a transaction so all three records are saved together.
        $conn->begin_transaction();

        try {
            foreach ($records as $record) {
                $ob_number = trim($record["ob_number"] ?? "");
                $date = trim($record["occurrence_date"] ?? "");
                $time = trim($record["occurrence_time"] ?? "");
                $complainant = trim($record["complainant_name"] ?? "");
                $incident_type = trim($record["incident_type"] ?? "");
                $description = trim($record["description"] ?? "");

                // Check that all required fields have values.
                if (
                    $ob_number === "" ||
                    $date === "" ||
                    $time === "" ||
                    $complainant === "" ||
                    $incident_type === "" ||
                    $description === ""
                ) {
                    throw new Exception("All fields are required for each occurrence.");
                }

                // Check that the selected incident is one of the six allowed types.
                if (!in_array($incident_type, $incident_types, true)) {
                    throw new Exception("Please select a valid incident type.");
                }

                // Validate the date format.
                $date_object = DateTime::createFromFormat("!Y-m-d", $date);
                if (!$date_object || $date_object->format("Y-m-d") !== $date) {
                    throw new Exception("One of the dates is invalid.");
                }

                // Validate the time format.
                if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
                    throw new Exception("One of the times is invalid.");
                }

                // Bind six text values to the prepared SQL statement.
                $stmt->bind_param(
                    "ssssss",
                    $ob_number,
                    $date,
                    $time,
                    $complainant,
                    $incident_type,
                    $description
                );

                $stmt->execute();
            }

            // Commit only after all three records have been inserted.
            $conn->commit();
            $success = "All three occurrence records were saved successfully.";
        } catch (Throwable $e) {
            // Undo all inserts if any record fails.
            $conn->rollback();
            $errors[] = $e->getMessage();
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Occurrences | XYZ Police Post</title>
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
            <h2>Record Three Occurrences</h2>
            <p class="muted">Complete all fields for each of the three records.</p>

            <?php if ($success !== ""): ?>
                <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
                <p><a href="homepage.php">View the saved records on the dashboard</a></p>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="record_occurrence.php">
                <?php for ($i = 0; $i < 3; $i++): ?>
                    <fieldset class="occurrence-card">
                        <legend>Occurrence Record <?php echo $i + 1; ?></legend>

                        <label for="ob_<?php echo $i; ?>">OB Number</label>
                        <input id="ob_<?php echo $i; ?>" type="text"
                               name="occurrences[<?php echo $i; ?>][ob_number]"
                               placeholder="Example: OB001/2026" required>

                        <label for="date_<?php echo $i; ?>">Date</label>
                        <input id="date_<?php echo $i; ?>" type="date"
                               name="occurrences[<?php echo $i; ?>][occurrence_date]" required>

                        <label for="time_<?php echo $i; ?>">Time</label>
                        <input id="time_<?php echo $i; ?>" type="time"
                               name="occurrences[<?php echo $i; ?>][occurrence_time]" required>

                        <label for="complainant_<?php echo $i; ?>">Complainant Name</label>
                        <input id="complainant_<?php echo $i; ?>" type="text"
                               name="occurrences[<?php echo $i; ?>][complainant_name]"
                               placeholder="Enter complainant's full name" required>

                        <label for="type_<?php echo $i; ?>">Incident Type</label>
                        <select id="type_<?php echo $i; ?>"
                                name="occurrences[<?php echo $i; ?>][incident_type]" required>
                            <option value="">Select incident type</option>
                            <?php foreach ($incident_types as $type): ?>
                                <option value="<?php echo htmlspecialchars($type); ?>">
                                    <?php echo htmlspecialchars($type); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="description_<?php echo $i; ?>">Description</label>
                        <textarea id="description_<?php echo $i; ?>"
                                  name="occurrences[<?php echo $i; ?>][description]"
                                  rows="4" placeholder="Describe what happened" required></textarea>
                    </fieldset>
                <?php endfor; ?>

                <button type="submit" class="btn">Save All Three Occurrences</button>
            </form>

            <p class="back-link"><a href="homepage.php">Back to Dashboard</a></p>
        </section>
    </main>
</div>
</body>
</html>
