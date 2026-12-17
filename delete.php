
<?php
// ============================================
// TASK 4: DELETE AN EXISTING OCCURRENCE
// SECURED VERSION
// ============================================

require_once "auth_check.php";

require_once "db_connection.php";
require_once "csrf.php";

$error = "";

// Retrieve the occurrence ID.
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit("Invalid occurrence ID.");
}

// Retrieve the selected occurrence.
$stmt = $conn->prepare(
    "SELECT * FROM occurrences WHERE id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$occurrence = $result->fetch_assoc();

$stmt->close();

if (!$occurrence) {
    http_response_code(404);
    exit("Occurrence record not found.");
}

// Process deletion only through POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify the CSRF security token.
    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {

        $error = "Invalid security token. Please refresh the page.";

    } else {

        $delete = $conn->prepare(
            "DELETE FROM occurrences WHERE id = ?"
        );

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

            <!-- Secure logout using POST -->
            <form method="POST" action="logout.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars(
                        generate_csrf_token(),
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                >

                <button type="submit" class="nav-logout">
                    Logout
                </button>

            </form>
        </nav>

    </header>

    <main class="main-content narrow-content">

        <section class="panel">

            <h2>Confirm Record Deletion</h2>

            <div class="alert error">
                You are about to permanently delete this occurrence record.
            </div>

            <?php if ($error !== ""): ?>

                <div class="alert error">
                    <?php echo htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </div>

            <?php endif; ?>

            <div class="record-preview">

                <p>
                    <strong>OB Number:</strong>
                    <?php echo htmlspecialchars($occurrence["ob_number"], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?php echo htmlspecialchars($occurrence["occurrence_date"], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Complainant:</strong>
                    <?php echo htmlspecialchars($occurrence["complainant_name"], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Incident Type:</strong>
                    <?php echo htmlspecialchars($occurrence["incident_type"], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    <strong>Description:</strong>
                    <?php echo htmlspecialchars($occurrence["description"], ENT_QUOTES, 'UTF-8'); ?>
                </p>

            </div>

            <!-- Deletion requires POST and a valid CSRF token -->
            <form method="POST" action="delete.php?id=<?php echo (int)$id; ?>">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars(
                        generate_csrf_token(),
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                >

                <button type="submit" class="btn btn-danger">
                    Yes, Delete Record
                </button>

                <a class="btn btn-secondary" href="homepage.php">
                    Cancel
                </a>

            </form>

        </section>

    </main>

</div>

</body>
</html>
