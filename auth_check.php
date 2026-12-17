
<?php
// ============================================
// XYZ POLICE POST
// AUTHENTICATION AND SESSION TIMEOUT
// ============================================

require_once "session_config.php";
session_start();

// Only authenticated officers can continue.
if (!isset($_SESSION["officer_id"])) {
    header("Location: login.php");
    exit();
}

// Maximum allowed inactivity: 15 minutes.
$timeout_duration = 900;

// Check whether the officer's session has expired.
if (
    isset($_SESSION["last_activity"]) &&
    (time() - $_SESSION["last_activity"]) > $timeout_duration
) {

    // Clear session data.
    $_SESSION = [];

    // Expire the session cookie.
    if (ini_get("session.use_cookies")) {

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            "",
            [
                "expires" => time() - 42000,
                "path" => $params["path"],
                "domain" => $params["domain"],
                "secure" => $params["secure"],
                "httponly" => $params["httponly"],
                "samesite" => $params["samesite"] ?? "Lax"
            ]
        );
    }

    // Destroy the expired session.
    session_destroy();

    header("Location: login.php?timeout=1");
    exit();
}

// Record the current activity time.
$_SESSION["last_activity"] = time();

?>
