<?php
// ============================================
// TASK 2: POLICE OFFICER REGISTRATION
// ============================================

session_start();
require_once "db_connection.php";

// If already logged in, go to the dashboard.
if (isset($_SESSION["officer_id"])) {
    header("Location: homepage.php");
    exit();
}

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Receive and clean the submitted form values.
    $full_name = trim($_POST["full_name"] ?? "");
    $work_id = trim($_POST["work_id"] ?? "");
    $plain_password = $_POST["password"] ?? "";

    // Check that all fields have been provided.
    if ($full_name === "" || $work_id === "" || $plain_password === "") {
        $errors[] = "Please complete all fields.";
    }

    if (strlen($plain_password) < 6) {
        $errors[] = "Password must contain at least 6 characters.";
    }

    // Check whether the Work ID is already registered.
    if (empty($errors)) {
        $check = $conn->prepare("SELECT id FROM users WHERE work_id = ?");
        $check->bind_param("s", $work_id);
        $check->execute();
        $existing = $check->get_result();

        if ($existing->num_rows > 0) {
            $errors[] = "That Work ID is already registered.";
        }
        $check->close();
    }

    // Save the new officer if validation succeeds.
    if (empty($errors)) {
        // Never store a plain-text password.
        $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO users (full_name, work_id, password) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("sss", $full_name, $work_id, $hashed_password);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: login.php?registered=1");
            exit();
        } else {
            $errors[] = "Registration could not be completed.";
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
    <title>Officer Registration | XYZ Police Post</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="brand">
            <div class="brand-mark">XYZ</div>
            <h1>XYZ Police Post</h1>
            <p>Occurrence Book Management System</p>
        </div>

        <h2>Officer Registration</h2>
        <p class="muted">Create an officer account to access the system.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="registration.php">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name"
                   value="<?php echo htmlspecialchars($_POST["full_name"] ?? ""); ?>"
                   placeholder="Enter your full name" required>

            <label for="work_id">Work ID</label>
            <input type="text" id="work_id" name="work_id"
                   value="<?php echo htmlspecialchars($_POST["work_id"] ?? ""); ?>"
                   placeholder="Enter your Work ID" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   placeholder="At least 6 characters" minlength="6" required>

            <button type="submit" class="btn">Register</button>
        </form>

        <p class="auth-switch">
            Already registered? <a href="login.php">Login here</a>
        </p>
    </div>
</div>
</body>
</html>
