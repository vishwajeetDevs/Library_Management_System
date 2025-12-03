<?php
// Include database helper functions
require_once '../database/helper.php';
// Get database connection
$conn = getDBConnection();
// Set response content type to JSON
header('Content-Type: application/json');

// Get entity type (books or students) and search term from URL parameters
$entity = $_GET['entity'] ?? '';
$search = $_GET['search'] ?? '';

// Handle books search
if ($entity === 'books') {
    // Get all books from database
    $data = selectData($conn, 'books')['data'];
    // If search term provided, filter books by title, author, or ISBN
    if ($search) {
        $data = array_filter($data, function($item) use ($search) {
            return stripos($item['title'], $search) !== false ||
                   stripos($item['author'], $search) !== false ||
                   stripos($item['isbn'], $search) !== false;
        });
    }
// Handle students search
} elseif ($entity === 'students') {
    // Get all students from database
    $data = selectData($conn, 'students')['data'];
    // If search term provided, filter students by name or email
    if ($search) {
        $data = array_filter($data, function($item) use ($search) {
            return stripos($item['name'], $search) !== false ||
                   stripos($item['email'], $search) !== false;
        });
    }
} else {
    // Invalid entity, return empty array
    $data = [];
}

// Output data as JSON
echo json_encode($data);
