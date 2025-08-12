<?php
// db_connect.php

// Error Reporting (for development only, disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// --- Database Configuration ---
// Define your database credentials.
// For production, consider using environment variables for these sensitive details.
$servername = "localhost"; // e.g., "localhost" or an IP address
$username = "root";        // Your MySQL username
$password = "";            // Your MySQL password (leave empty if none)
$dbname = "telemed_db";    // The name of your database

// --- Establish Database Connection ---
// Create a new MySQLi connection object
$conn = new mysqli($servername, $username, $password, $dbname);

// Check if the connection was successful
if ($conn->connect_error) {
    // If connection fails, terminate the script and display an error message.
    // In a production environment, you would log this error and show a generic message to the user.
    die("Connection failed: " . $conn->connect_error);
}

// Set character set to UTF-8 for proper handling of various characters
$conn->set_charset("utf8");

// You can optionally start the session here if this file is always included
// before any other session-dependent code, but it's often better to start
// it in a main config or entry point file like 'config.php' or 'index.php'.
// session_start();

?>
