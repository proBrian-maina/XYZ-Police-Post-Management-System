
<?php
// ============================================
// XYZ POLICE POST
// OFFICER REGISTRATION
// ============================================

session_start();

require_once "db_connection.php";
require_once "csrf.php";

// Redirect already logged-in officers.
if (isset($_SESSION["officer_id"])) {
    header("Location: homepage.php");
    exit();
}

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // STEP 1: Verify CSRF security token.
    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {

        $errors[] = "Invalid security token. Please refresh the page.";

    } else {

        // STEP 2: Receive submitted form values.
        $full_name = trim($_POST["full_name"] ?? "");
        $work_id = trim($_POST["work_id"] ?? "");
        $plain_password = $_POST["password"] ?? "";

        // STEP 3: Validate submitted information.
        if ($full_name === "" || $work_id === "" || $plain_password === "") {
            $errors[] = "Please complete all fields.";
        }

        if (strlen($plain_password) < 8) {
            $errors[] = "Password must contain at least 8 characters.";
        }

        // STEP 4: Check for duplicate Work ID.
        if (empty($errors)) {

            $check = $conn->prepare(
                "SELECT id FROM users WHERE work_id = ?"
            );

            $check->bind_param("s", $work_id);
            $check->execute();

            $existing = $check->get_result();

            if ($existing->num_rows > 0) {
                $errors[] = "That Work ID is already registered.";
            }

            $check->close();
        }

        // STEP 5: Register officer if validation succeeds.
        if (empty($errors)) {

            // Hash password before storing it.
            $hashed_password = password_hash(
                $plain_password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, work_id, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "sss",
                $full_name,
                $work_id,
                $hashed_password
            );

            if ($stmt->execute()) {

                $stmt->close();

                header("Location: login.php?registered=1");
                exit();

            } else {

                $errors[] = "Registration could not be completed.";
                $stmt->close();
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

        <p class="muted">
            Create an officer account to access the system.
        </p>

        <?php if (!empty($errors)): ?>

            <div class="alert error">

                <?php foreach ($errors as $error): ?>

                    <p>
                        <?php echo htmlspecialchars(
                            $error,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <form method="POST" action="registration.php">

            <!-- CSRF Security Token -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(
                    generate_csrf_token(),
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
            >

            <label for="full_name">Full Name</label>

            <input
                type="text"
                id="full_name"
                name="full_name"
                value="<?php echo htmlspecialchars(
                    $_POST["full_name"] ?? "",
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                placeholder="Enter your full name"
                required
            >

            <label for="work_id">Work ID</label>

            <input
                type="text"
                id="work_id"
                name="work_id"
                value="<?php echo htmlspecialchars(
                    $_POST["work_id"] ?? "",
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                placeholder="Enter your Work ID"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="At least 8 characters"
                minlength="8"
                required
            >

            <button type="submit" class="btn">
                Register
            </button>

        </form>

        <p class="auth-switch">
            Already registered?
            <a href="login.php">Login here</a>
        </p>

    </div>

</div>

</body>
</html>
