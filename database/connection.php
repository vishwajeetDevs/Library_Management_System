<?php
// Database configuration constants
// These define the database connection details
define('DB_HOST', 'localhost'); // Database server host (usually localhost for local development)
define('DB_NAME', 'library_management'); // Name of the database to connect to
define('DB_USER', 'root'); // Database username (default for XAMPP is 'root')
define('DB_PASS', ''); // Database password (empty for default XAMPP setup)

// Function to get database connection using singleton pattern
function getDBConnection() {
    // Static variable ensures only one connection is created and reused
    static $conn = null;

    // Check if connection hasn't been created yet
    if ($conn === null) {
        // Create new mysqli connection using defined constants
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        // Check for connection errors
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        // Set character set to UTF-8 for proper handling of special characters
        $conn->set_charset("utf8mb4");
    }

    // Return the database connection
    return $conn;
}
