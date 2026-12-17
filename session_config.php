
<?php
// ============================================
// XYZ POLICE POST
// SESSION SECURITY CONFIGURATION
// ============================================

// Prevent PHP from accepting session IDs through URLs.
ini_set("session.use_only_cookies", "1");

// Reject uninitialized session IDs.
ini_set("session.use_strict_mode", "1");

// Prevent JavaScript from accessing the session cookie.
ini_set("session.cookie_httponly", "1");

// Determine whether the application is using HTTPS.
$is_https = (
    isset($_SERVER["HTTPS"]) &&
    $_SERVER["HTTPS"] !== "off"
);

// Configure session cookie security.
session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "domain" => "",
    "secure" => $is_https,
    "httponly" => true,
    "samesite" => "Lax"
]);
?>
