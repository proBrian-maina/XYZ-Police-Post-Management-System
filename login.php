<?php
// ============================================
// TASK 2: POLICE OFFICER LOGIN
// ============================================

session_start();
require_once "db_connection.php";

// Do not show the login form to an already logged-in officer.
if (isset($_SESSION["officer_id"])) {
    header("Location: homepage.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $work_id = trim($_POST["work_id"] ?? "");
    $plain_password = $_POST["password"] ?? "";

    if ($work_id === "" || $plain_password === "") {
        $error = "Enter both your Work ID and password.";
    } else {
        // Find the account matching the submitted Work ID.
        $stmt = $conn->prepare(
            "SELECT id, full_name, work_id, password FROM users WHERE work_id = ?"
        );
        $stmt->bind_param("s", $work_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $officer = $result->fetch_assoc();

            // Compare the submitted password with the stored password hash.
            if (password_verify($plain_password, $officer["password"])) {
                session_regenerate_id(true);

                $_SESSION["officer_id"] = $officer["id"];
                $_SESSION["full_name"] = $officer["full_name"];
                $_SESSION["work_id"] = $officer["work_id"];

                header("Location: homepage.php");
                exit();
            }
        }

        // Use one general message for an unknown Work ID or wrong password.
        $error = "Invalid Work ID or password.";
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Officer Login | XYZ Police Post</title>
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

        <h2>Officer Login</h2>
        <p class="muted">Sign in using your registered Work ID.</p>

        <?php if (isset($_GET["registered"])): ?>
            <div class="alert success">
                Registration successful. You can now log in.
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <label for="work_id">Work ID</label>
            <input type="text" id="work_id" name="work_id"
                   value="<?php echo htmlspecialchars($_POST["work_id"] ?? ""); ?>"
                   placeholder="Enter your Work ID" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   placeholder="Enter your password" required>

            <button type="submit" class="btn">Login</button>
        </form>

        <p class="auth-switch">
            Don't have an account? <a href="registration.php">Register here</a>
        </p>
    </div>
</div>
</body>
</html>
