<?php
require_once '../includes/config.php';
require_once '../includes/auth_check.php';

if ($_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

// Process CSV upload
$error = '';
$success = '';
$class_id = (int)$_POST['class_id'];
$date = $_POST['date'];
$session_type = $_POST['session_type'];

// Validate teacher access to class
$stmt = $pdo->prepare("SELECT * FROM classes 
                      WHERE class_id = ? AND assigned_teacher_id = ?");
$stmt->execute([$class_id, $_SESSION['user_id']]);
$class = $stmt->fetch();

if (!$class) {
    die("You don't have access to this class");
}

if ($_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    $error = "File upload error: " . $_FILES['csv_file']['error'];
} else {
    $file = $_FILES['csv_file']['tmp_name'];
    $handle = fopen($file, 'r');
    
    // Skip header row
    fgetcsv($handle);
    
    $successCount = 0;
    $errorCount = 0;
    $errors = [];
    
    try {
        $pdo->beginTransaction();
        
        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) < 2) {
                $errorCount++;
                $errors[] = "Invalid row format";
                continue;
            }
            
            $student_number = trim($data[0]);
            $status = trim($data[1]);
            $remarks = isset($data[2]) ? trim($data[2]) : '';
            
            // Validate status
            if (!in_array($status, ['Present', 'Absent', 'Late', 'Excused'])) {
                $errorCount++;
                $errors[] = "Invalid status for $student_number: $status";
                continue;
            }
            
            // Get student ID
            $stmt = $pdo->prepare("SELECT s.student_id 
                                  FROM students s
                                  JOIN classes c ON s.class_id = c.class_id
                                  WHERE s.student_number = ? AND c.class_id = ?");
            $stmt->execute([$student_number, $class_id]);
            $student = $stmt->fetch();
            
            if (!$student) {
                $errorCount++;
                $errors[] = "Student not found: $student_number";
                continue;
            }
            
            $student_id = $student['student_id'];
            
            // Check if record exists
            $stmt = $pdo->prepare("SELECT attendance_id FROM attendance 
                                  WHERE class_id = ? 
                                  AND student_id = ? 
                                  AND date = ? 
                                  AND session_type = ?");
            $stmt->execute([$class_id, $student_id, $date, $session_type]);
            $exists = $stmt->fetch();
            
            if ($exists) {
                // Update existing record
                $stmt = $pdo->prepare("UPDATE attendance 
                                      SET status = ?, remarks = ?
                                      WHERE attendance_id = ?");
                $stmt->execute([$status, $remarks, $exists['attendance_id']]);
            } else {
                // Insert new record
                $stmt = $pdo->prepare("INSERT INTO attendance 
                                      (class_id, student_id, date, session_type, status, remarks) 
                                      VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $class_id, 
                    $student_id, 
                    $date, 
                    $session_type, 
                    $status, 
                    $remarks
                ]);
            }
            
            $successCount++;
        }
        
        $pdo->commit();
        $success = "Successfully imported $successCount attendance records";
        
        if ($errorCount > 0) {
            $error = "Failed to import $errorCount records. Errors: " . implode(', ', $errors);
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error processing CSV: " . $e->getMessage();
    }
    
    fclose($handle);
}

// Store messages in session and redirect back
$_SESSION['csv_upload_success'] = $success;
$_SESSION['csv_upload_error'] = $error;

header("Location: attendance.php?class_id=$class_id&date=$date&session_type=$session_type");
exit();