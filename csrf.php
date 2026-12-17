
<?php

// XYZ POLICE POST
// CSRF SECURITY FUNCTIONS


// Generate or retrieve a CSRF token.
function generate_csrf_token() {

    if (
        !isset($_SESSION["csrf_token"]) ||
        !is_string($_SESSION["csrf_token"])
    ) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

// Verify a submitted CSRF token.
function verify_csrf_token($submitted_token) {

    if (
        !is_string($submitted_token) ||
        !isset($_SESSION["csrf_token"]) ||
        !is_string($_SESSION["csrf_token"])
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION["csrf_token"],
        $submitted_token
    );
}
?>
