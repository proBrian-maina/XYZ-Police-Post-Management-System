<?php
// ============================================
// TASK 2: LOG OUT THE CURRENT OFFICER
// ============================================

session_start();

// Remove all session variables.
$_SESSION = [];

// Destroy the current session.
session_destroy();

// Return the officer to the login page.
header("Location: login.php");
exit();
?>
