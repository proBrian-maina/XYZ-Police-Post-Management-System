<?php
// ============================================
// TASK 4: EDIT AN EXISTING OCCURRENCE
// ============================================


require_once "auth_check.php";

require_once "db_connection.php";
require_once "csrf.php";

if (!isset($_SESSION["officer_id"])) {
    header("Location: login.php");
    exit();
}

$incident_types = [
    "Theft",
    "Assault",
    "Fraud",
    "Traffic Accident",
    "Missing Person",
    "Burglary"
];

$error = "";

// Get the selected record ID from the URL.
// On form submission, the hidden POST ID is also checked.
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $posted_id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
    if ($posted_id) {
        $id = $posted_id;
    }
}

if (!$id || $id < 1) {
    die("Invalid occurrence ID.");
}

// Retrieve the existing record.
$stmt = $conn->prepare("SELECT * FROM occurrences WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$occurrence = $result->fetch_assoc();
$stmt->close();

if (!$occurrence) {
    die("Occurrence record not found.");
}

// Process changes submitted through the form.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token before processing changes.
    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {

        $error = "Invalid security token. Please refresh the page.";

    } else {


    $ob_number = trim($_POST["ob_number"] ?? "");
    $date = trim($_POST["occurrence_date"] ?? "");
    $time = trim($_POST["occurrence_time"] ?? "");
    $complainant = trim($_POST["complainant_name"] ?? "");
    $incident_type = trim($_POST["incident_type"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if (
        $ob_number === "" ||
        $date === "" ||
        $time === "" ||
        $complainant === "" ||
        $incident_type === "" ||
        $description === ""
    ) {
        $error = "Please complete all fields.";
    } elseif (!in_array($incident_type, $incident_types, true)) {
        $error = "Please select a valid incident type.";
    } else {
        $date_object = DateTime::createFromFormat("!Y-m-d", $date);

        if (!$date_object || $date_object->format("Y-m-d") !== $date) {
            $error = "Please enter a valid date.";
        } elseif (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
            $error = "Please enter a valid time.";
        } else {
            // Update only the row matching the selected ID.
            $update = $conn->prepare(
                "UPDATE occurrences
                 SET ob_number = ?, occurrence_date = ?, occurrence_time = ?,
                     complainant_name = ?, incident_type = ?, description = ?
                 WHERE id = ?"
            );

            $update->bind_param(
                "ssssssi",
                $ob_number,
                $date,
                $time,
                $complainant,
                $incident_type,
                $description,
                $id
            );

            if ($update->execute()) {
                $update->close();
                header("Location: homepage.php?updated=1");
                exit();
            } else {
                $error = "The occurrence could not be updated.";
            }

            $update->close();
        }
    }

    // Keep the submitted values in the form if validation fails.
    $occurrence["ob_number"] = $ob_number;
    $occurrence["occurrence_date"] = $date;
    $occurrence["occurrence_time"] = $time;
    $occurrence["complainant_name"] = $complainant;
    $occurrence["incident_type"] = $incident_type;
    $occurrence["description"] = $description;
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Occurrence | XYZ Police Post</title>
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
            <form action="logout.php" method="POST">
    <input
        type="hidden"
        name="csrf_token"
        value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"
    >
    <button type="submit" class="nav-logout">Logout</button>
</form>
        </nav>
    </header>

    <main class="main-content narrow-content">
        <section class="panel">
            <h2>Edit Occurrence Record</h2>
            <p class="muted">Update the details below and save your changes.</p>

            <?php if ($error !== ""): ?>
                <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

          <form method="POST" action="edit.php?id=<?php echo (int)$id; ?>">

    <input type="hidden" name="id" value="<?php echo (int)$id; ?>">

    <input
        type="hidden"
        name="csrf_token"
        value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"
    >

                <label for="ob_number">OB Number</label>
                <input id="ob_number" type="text" name="ob_number"
                       value="<?php echo htmlspecialchars($occurrence["ob_number"]); ?>" required>

                <label for="occurrence_date">Date</label>
                <input id="occurrence_date" type="date" name="occurrence_date"
                       value="<?php echo htmlspecialchars($occurrence["occurrence_date"]); ?>" required>

                <label for="occurrence_time">Time</label>
                <input id="occurrence_time" type="time" name="occurrence_time"
                       value="<?php echo htmlspecialchars(substr($occurrence["occurrence_time"], 0, 5)); ?>" required>

                <label for="complainant_name">Complainant Name</label>
                <input id="complainant_name" type="text" name="complainant_name"
                       value="<?php echo htmlspecialchars($occurrence["complainant_name"]); ?>" required>

                <label for="incident_type">Incident Type</label>
                <select id="incident_type" name="incident_type" required>
                    <?php foreach ($incident_types as $type): ?>
                        <option value="<?php echo htmlspecialchars($type); ?>"
                            <?php echo ($occurrence["incident_type"] === $type) ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($type); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5" required><?php
                    echo htmlspecialchars($occurrence["description"]);
                ?></textarea>

                <button type="submit" class="btn">Update Occurrence</button>
            </form>

            <p class="back-link"><a href="homepage.php">Cancel and return to dashboard</a></p>
        </section>
    </main>
</div>
</body>
</html>
