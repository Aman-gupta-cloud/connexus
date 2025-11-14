<?php
// ==========================================
// 🧾 Download CSV - SimpleForm
// ==========================================

// Database connection
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Fetch all data
$sql = "SELECT * FROM users";
$result = $conn->query($sql);

// Set CSV headers
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="users_data.csv"');

// Open output stream
$output = fopen('php://output', 'w');

// Write column headers
fputcsv($output, ['ID', 'Name', 'Email', 'Phone', 'Message', 'Registered At']);

// Write data rows
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['id'],
            $row['name'],
            $row['email'],
            $row['phone'],
            $row['message'],
            $row['created_at']
        ]);
    }
}

// Close file and DB
fclose($output);
$conn->close();
exit;
?>
