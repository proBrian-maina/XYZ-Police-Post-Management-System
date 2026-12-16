<?php
// Send logged-in officers to the dashboard.
// Send everyone else to the login page.
session_start();

if (isset($_SESSION["officer_id"])) {
    header("Location: homepage.php");
    exit();
}

header("Location: login.php");
exit();
?>
