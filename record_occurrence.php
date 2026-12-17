
<?php
// ============================================
// TASK 3: RECORD ONE OCCURRENCE
// ============================================

require_once "auth_check.php";

require_once "db_connection.php";
require_once "csrf.php";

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

// Process one occurrence submitted by the officer.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token.
    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {

        $errors[] = "Invalid security token. Please refresh the page.";

    } else {

        $ob_number = trim($_POST["ob_number"] ?? "");
        $date = trim($_POST["occurrence_date"] ?? "");
        $time = trim($_POST["occurrence_time"] ?? "");
        $complainant = trim($_POST["complainant_name"] ?? "");
        $incident_type = trim($_POST["incident_type"] ?? "");
        $description = trim($_POST["description"] ?? "");

        // Check that all required fields have values.
        if (
            $ob_number === "" ||
            $date === "" ||
            $time === "" ||
            $complainant === "" ||
            $incident_type === "" ||
            $description === ""
        ) {
            $errors[] = "All fields are required.";
        }

        // Validate the selected incident type.
        if (
            !in_array($incident_type, $incident_types, true)
        ) {
            $errors[] = "Please select a valid incident type.";
        }

        // Validate the date format.
        $date_object = DateTime::createFromFormat("!Y-m-d", $date);

        if (
            !$date_object ||
            $date_object->format("Y-m-d") !== $date
        ) {
            $errors[] = "Please enter a valid date.";
        }

        // Validate the time format.
        if (
            !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)
        ) {
            $errors[] = "Please enter a valid time.";
        }

        // Save the occurrence if validation succeeds.
        if (empty($errors)) {

            $stmt = $conn->prepare(
                "INSERT INTO occurrences
                (ob_number, occurrence_date, occurrence_time,
                 complainant_name, incident_type, description)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            if ($stmt) {

                $stmt->bind_param(
                    "ssssss",
                    $ob_number,
                    $date,
                    $time,
                    $complainant,
                    $incident_type,
                    $description
                );

                if ($stmt->execute()) {

                    $success = "Occurrence record saved successfully.";

                    // Generate a fresh CSRF token after submission.
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                    // Clear submitted values after successful saving.
                    $_POST = [];

                } else {

                    $errors[] = "Unable to save the occurrence. Please try again.";
                }

                $stmt->close();

            } else {

                $errors[] = "Database error. Please try again later.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Occurrence | XYZ Police Post</title>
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

            <h2>Record New Occurrence</h2>

            <p class="muted">
                Enter the details of one occurrence at a time.
            </p>

            <?php if ($success !== ""): ?>

                <div class="alert success">
                    <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                </div>

                <p>
                    <a href="homepage.php">
                        View saved records on the dashboard
                    </a>
                </p>

            <?php endif; ?>

            <?php if (!empty($errors)): ?>

                <div class="alert error">

                    <?php foreach ($errors as $error): ?>

                        <p>
                            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <form method="POST" action="record_occurrence.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"
                >

                <label for="ob_number">OB Number</label>

                <input
                    type="text"
                    id="ob_number"
                    name="ob_number"
                    value="<?php echo htmlspecialchars($_POST["ob_number"] ?? "", ENT_QUOTES, 'UTF-8'); ?>"
                    placeholder="Example: OB001/2026"
                    required
                >

                <label for="occurrence_date">Date</label>

                <input
                    type="date"
                    id="occurrence_date"
                    name="occurrence_date"
                    value="<?php echo htmlspecialchars($_POST["occurrence_date"] ?? "", ENT_QUOTES, 'UTF-8'); ?>"
                    required
                >

                <label for="occurrence_time">Time</label>

                <input
                    type="time"
                    id="occurrence_time"
                    name="occurrence_time"
                    value="<?php echo htmlspecialchars($_POST["occurrence_time"] ?? "", ENT_QUOTES, 'UTF-8'); ?>"
                    required
                >

                <label for="complainant_name">Complainant Name</label>

                <input
                    type="text"
                    id="complainant_name"
                    name="complainant_name"
                    value="<?php echo htmlspecialchars($_POST["complainant_name"] ?? "", ENT_QUOTES, 'UTF-8'); ?>"
                    placeholder="Enter complainant's full name"
                    required
                >

                <label for="incident_type">Incident Type</label>

                <select id="incident_type" name="incident_type" required>

                    <option value="">Select incident type</option>

                    <?php foreach ($incident_types as $type): ?>

                        <option
                            value="<?php echo htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php echo (($_POST["incident_type"] ?? "") === $type) ? "selected" : ""; ?>
                        >
                            <?php echo htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    placeholder="Describe what happened"
                    required
                ><?php echo htmlspecialchars($_POST["description"] ?? "", ENT_QUOTES, 'UTF-8'); ?></textarea>

                <button type="submit" class="btn">
                    Save Occurrence
                </button>

            </form>

            <p class="back-link">
                <a href="homepage.php">Back to Dashboard</a>
            </p>

        </section>

    </main>

</div>

</body>
</html>
