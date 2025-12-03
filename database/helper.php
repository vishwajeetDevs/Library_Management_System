<?php

include_once __DIR__ . '/connection.php';

// Function to select data from database with optional WHERE conditions
function selectData($conn, $table, $where = [])
{
    // SQL query to select all columns from the specified table
    $sql = "SELECT * FROM $table";
    $values = [];
    $types = '';

    // Build WHERE clause if conditions provided
    if (!empty($where)) {
        $conditions = [];
        foreach ($where as $column => $value) {
            $conditions[] = "$column = ?";
            $values[] = $value;
            $types .= 's'; // String type for prepared statements
        }
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    // Prepare the SQL statement
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        return ['status' => false, 'message' => 'Failed to prepare statement'];
    }

    // Bind parameters if any
    if (!empty($values)) {
        $stmt->bind_param($types, ...$values);
    }

    // Execute the query
    $stmt->execute();
    $result = $stmt->get_result();

    // Fetch all rows as associative arrays
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    // Close the statement
    $stmt->close();

    // Return the result
    return ['status' => true, 'data' => $data];
}

// Function to insert new data into database table
function insertData($conn, $table, $data = [])
{
    // Columns to insert
    $columns = implode(", ", array_keys($data));
    // Placeholders for values
    $placeholders = implode(", ", array_fill(0, count($data), '?'));

    // SQL query to insert data
    $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return ["status" => false, "status_code" => 500, "message" => "Prepare failed: " . $conn->error];
    }

    // Types and values for binding
    $types = str_repeat('s', count($data));
    $values = array_values($data);
    $stmt->bind_param($types, ...$values);

    // Execute the query
    if ($stmt->execute()) {
        return [
            "status" => true,
            "status_code" => 200,
            "insert_id" => $conn->insert_id,
            "message" => "Inserted successfully"
        ];
    } else {
        return ["status" => false, "status_code" => 400, "message" => $stmt->error];
    }
}

// Function to update existing data in database table
function updateData($conn, $table, $data = [], $where = [])
{
    // Check for missing WHERE condition
    if (empty($where))
        return ["status" => false, "status_code" => 400, "message" => "Missing WHERE condition"];

    // Build SET clause
    $set = [];
    foreach ($data as $key => $value) $set[] = "$key = ?";
    // Build WHERE clause
    $conditions = [];
    foreach ($where as $key => $value) $conditions[] = "$key = ?";

    // SQL query to update data
    $query = "UPDATE `$table` SET " . implode(", ", $set) . " WHERE " . implode(" AND ", $conditions);
    $stmt = $conn->prepare($query);

    if (!$stmt) {
        return ["status" => false, "status_code" => 500, "message" => $conn->error];
    }

    // Types and values for binding
    $values = array_merge(array_values($data), array_values($where));
    $types = str_repeat('s', count($values));
    $stmt->bind_param($types, ...$values);

    // Execute the query
    if ($stmt->execute()) {
        return ["status" => true, "status_code" => 200, "message" => "Updated successfully"];
    } else {
        return ["status" => false, "status_code" => 500, "message" => $stmt->error];
    }
}

// Function to delete data from database table
function deleteData($conn, $table, $where = [])
{
    // Check for missing WHERE condition
    if (empty($where)) return ["status" => false, "status_code" => 400, "message" => "Missing WHERE condition"];

    // Build WHERE clause
    $conditions = [];
    foreach ($where as $key => $value) $conditions[] = "$key = ?";

    // SQL query to delete data
    $query = "DELETE FROM `$table` WHERE " . implode(" AND ", $conditions);
    $stmt = $conn->prepare($query);

    if (!$stmt) {
        return ["status" => false, "status_code" => 500, "message" => $conn->error];
    }

    // Types and values for binding
    $values = array_values($where);
    $types = str_repeat('s', count($values));
    $stmt->bind_param($types, ...$values);

    // Execute the query
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            return ["status" => true, "status_code" => 200, "message" => "Deleted successfully"];
        } else {
            return ["status" => false, "status_code" => 404, "message" => "No record found to delete"];
        }
    } else {
        return ["status" => false, "status_code" => 500, "message" => $stmt->error];
    }
}

// Function for executing complex SELECT queries with JOINs
function executeSelect($query, $params = []) {
    // Get database connection
    $conn = getDBConnection();
    // Prepare the SQL statement
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        return [];
    }
    // Bind parameters if provided
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    // Execute the query
    $stmt->execute();
    $result = $stmt->get_result();
    $data = [];
    // Fetch all results
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    // Close the statement
    $stmt->close();
    return $data;
}