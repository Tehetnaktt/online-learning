<?php
require 'forms/dbconnection.php'; // Adjust the path as necessary

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Test a query
$query = "SELECT * FROM courses LIMIT 1";
$result = $conn->query($query);

if ($result) {
    echo "Query executed successfully.";
    while ($row = $result->fetch_assoc()) {
        print_r($row); // Output the row data
    }
} else {
    die("Query failed: " . $conn->error);
}

$conn->close();
?>