<?php
require_once '../includes/config.php';
require_once '../includes/auth_check.php';

$class_id = (int)$_GET['class_id'];
$start_date = $_GET['start_date'];
$end_date = $_GET['end_date'];

// Validate inputs and permissions...

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="attendance_export.csv"');

$output = fopen('php://output', 'w');

// Write CSV headers
fputcsv($output, ['Student ID', 'Name', 'Date', 'Status', 'Remarks']);

// Fetch data
$stmt = $pdo->prepare("
    SELECT s.student_number, s.first_name, s.last_name, a.date, a.status, a.remarks
    FROM attendance a
    JOIN students s ON s.student_id = a.student_id
    WHERE a.class_id = ? AND a.date BETWEEN ? AND ?
");
$stmt->execute([$class_id, $start_date, $end_date]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['student_number'],
        $row['last_name'] . ', ' . $row['first_name'],
        $row['date'],
        $row['status'],
        $row['remarks']
    ]);
}

fclose($output);
exit;