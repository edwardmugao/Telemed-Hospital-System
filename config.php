<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$servername = "localhost"; 
$username = "root";     
$password = "";            
$dbname = "telemed_db";    

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username, $password);

// Check if the initial connection to MySQL server was successful
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


// Create the database if it does not exist
$sql_create_db = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql_create_db) === TRUE) {
    // Select the newly created or existing database
    $conn->select_db($dbname);


    $sql_create_table = "
    CREATE TABLE IF NOT EXISTS users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('patient', 'doctor', 'admin') NOT NULL DEFAULT 'patient',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    if ($conn->query($sql_create_table) === TRUE) {
    
    } else {
        // Handle table creation errors gracefully
        die("Error creating table: " . $conn->error);
    }
} else {
    // Handle database creation errors
    die("Error creating database: " . $conn->error);
}


$conn->close();
$conn = new mysqli($servername, $username, $password, $dbname);

// Re-check connection after selecting the database
if ($conn->connect_error) {
    die("Connection failed after selecting DB: " . $conn->connect_error);
}


session_start();



?>