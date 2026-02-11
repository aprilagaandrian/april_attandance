<?php
require_once '../includes/config.php';

$class_id = (int)$_GET['class_id'];
$date = $_GET['date'];
$session_type = $_GET['session_type'] ?? null;

// Validate inputs
if(!$class_id || !DateTime::createFromFormat('Y-m-d', $date)) {
    die("Invalid parameters");
}

// Fetch students
$stmt = $pdo->prepare("
    SELECT s.*, a.status, a.remarks 
    FROM students s
    LEFT JOIN attendance a 
        ON a.student_id = s.student_id 
        AND a.date = ? 
        AND a.session_type " . ($session_type ? "= ?" : "IS NULL") . "
    WHERE s.class_id = ?
");
$params = [$date];
if($session_type) $params[] = $session_type;
$params[] = $class_id;
$stmt->execute($params);
$students = $stmt->fetchAll();

if(empty($students)) {
    echo '<div class="alert alert-info">No students found in this class</div>';
    exit;
}

// Build attendance form
echo '<form id="attendanceForm">';
echo '<input type="hidden" name="date" value="'.$date.'">';
if($session_type) echo '<input type="hidden" name="session_type" value="'.$session_type.'">';

echo '<div class="table-responsive">';
echo '<table class="table table-bordered">';
echo '<thead><tr>
        <th>Student ID</th>
        <th>Name</th>
        <th>Status</th>
        <th>Remarks</th>
      </tr></thead><tbody>';

foreach($students as $student) {
    echo '<tr>';
    echo '<td>'.htmlspecialchars($student['student_number']).'</td>';
    echo '<td>'.htmlspecialchars($student['last_name'].', '.$student['first_name']).'</td>';
    
    // Status options
    echo '<td><select name="status['.$student['student_id'].']" class="form-select">';
    $options = ['Present','Absent','Late','Excused'];
    foreach($options as $opt) {
        $selected = $student['status'] === $opt ? 'selected' : '';
        echo '<option value="'.$opt.'" '.$selected.'>'.$opt.'</option>';
    }
    echo '</select></td>';
    
    // Remarks
    echo '<td><input type="text" name="remarks['.$student['student_id'].']" 
          value="'.htmlspecialchars($student['remarks']).'" class="form-control"></td>';
    echo '</tr>';
}

echo '</tbody></table></div>';
echo '<button type="button" id="saveAttendance" class="btn btn-primary">Save Attendance</button>';
echo '</form>';

// Add save functionality
?>
<script>
$('#saveAttendance').click(function() {
    $.ajax({
        url: 'save_attendance.php',
        type: 'POST',
        data: {
            class_id: <?= $class_id ?>,
            data: $('#attendanceForm').serialize()
        },
        success: function(response) {
            const res = JSON.parse(response);
            if(res.success) {
                toastr.success('Attendance saved!');
            } else {
                toastr.error('Error: ' + res.message);
            }
        }
    });
});
</script>