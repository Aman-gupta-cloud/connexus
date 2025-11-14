<?php
require('fpdf/fpdf.php');

// Database connection
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// If user searched, apply same filter as retrieve.php
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
if (!empty($search)) {
    $sql = "SELECT * FROM users WHERE name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%'";
} else {
    $sql = "SELECT * FROM users";
}
$result = $conn->query($sql);

// Create PDF
$pdf = new FPDF();
$pdf->AddPage();

// ---------- HEADER ----------
$pdf->SetFont('Arial', 'B', 18);
$pdf->SetTextColor(17, 153, 142); // teal color
$pdf->Cell(0, 10, 'SimpleForm - Registered Users Report', 0, 1, 'C');

$pdf->SetFont('Arial', '', 12);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 8, 'Generated on: ' . date('d M Y, h:i A'), 0, 1, 'C');
$pdf->Ln(5);

// ---------- TABLE HEADER ----------
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetFillColor(17, 153, 142); 
$pdf->SetTextColor(255, 255, 255);

$pdf->Cell(10, 10, 'ID', 1, 0, 'C', true);
$pdf->Cell(35, 10, 'Name', 1, 0, 'C', true);
$pdf->Cell(45, 10, 'Email', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Phone', 1, 0, 'C', true);
$pdf->Cell(50, 10, 'Message', 1, 0, 'C', true);
$pdf->Cell(20, 10, 'Date', 1, 1, 'C', true);

// ---------- TABLE BODY ----------
$pdf->SetFont('Arial', '', 11);
$pdf->SetTextColor(0, 0, 0);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $pdf->Cell(10, 10, $row['id'], 1, 0, 'C');
        $pdf->Cell(35, 10, $row['name'], 1, 0, 'C');
        $pdf->Cell(45, 10, $row['email'], 1, 0, 'C');
        $pdf->Cell(30, 10, $row['phone'], 1, 0, 'C');
        $pdf->Cell(50, 10, substr($row['message'], 0, 30), 1, 0, 'C');
        $pdf->Cell(20, 10, date('d-m', strtotime($row['created_at'])), 1, 1, 'C');
    }
} else {
    $pdf->Cell(190, 10, 'No records found.', 1, 1, 'C');
}

// ---------- FOOTER ----------
$pdf->Ln(5);
$pdf->SetFont('Arial', 'I', 10);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 10, '© ' . date('Y') . ' SimpleForm Project | Generated Report', 0, 1, 'C');

// Output PDF
$pdf->Output('I', 'SimpleForm_Report.pdf');
?>
