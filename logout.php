<?php
// logout.php

// Include the config file to ensure session is started and access global settings
require_once 'config.php';

// Unset all of the session variables.
// This effectively clears all data stored in the current session.
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie.
// Note: This will destroy the session, and not just the session data!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finally, destroy the session.
session_destroy();

// Redirect to the login page after logout
header("location: login.php");
exit(); // Ensure no further code is executed after redirection
?>