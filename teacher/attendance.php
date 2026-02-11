<?php
require_once '../includes/config.php';
require_once '../includes/auth_check.php';

// Verify teacher role
if ($_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];
$class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$session_type = isset($_GET['session_type']) ? $_GET['session_type'] : 'lecture';

// Validate class access
if ($class_id) {
    $stmt = $pdo->prepare("SELECT * FROM classes 
                          WHERE class_id = ? AND assigned_teacher_id = ?");
    $stmt->execute([$class_id, $teacher_id]);
    $class = $stmt->fetch();
    
    if (!$class) {
        die("You don't have access to this class");
    }
}

// Fetch teacher's classes
$stmt = $pdo->prepare("SELECT * FROM classes WHERE assigned_teacher_id = ?");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();

// Fetch students if class is selected
$students = [];
if ($class_id) {
    $stmt = $pdo->prepare("SELECT s.*, a.status, a.remarks 
                          FROM students s
                          LEFT JOIN attendance a 
                            ON a.student_id = s.student_id 
                            AND a.date = ?
                            AND a.session_type = ?
                          WHERE s.class_id = ?
                          ORDER BY s.last_name, s.first_name");
    $stmt->execute([$date, $session_type, $class_id]);
    $students = $stmt->fetchAll();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $class_id) {
    $attendance_data = $_POST['attendance'];
    
    try {
        $pdo->beginTransaction();
        
        foreach ($attendance_data as $student_id => $data) {
            $status = $data['status'];
            $remarks = $data['remarks'] ?? '';
            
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
        }
        
        $pdo->commit();
        $success = "Attendance saved successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error saving attendance: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Attendance | ISPSC Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        :root {
            --primary: #7A091F;
            --secondary: #5a0718;
            --light: #f8f9fa;
            --dark: #343a40;
            --sidebar-width: 250px;
        }
        
        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100%;
            width: var(--sidebar-width);
            background-color: var(--primary);
            color: white;
            padding-top: 20px;
            z-index: 1000;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar-brand {
            padding: 20px 15px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
        }
        
        .topbar {
            background-color: white;
            padding: 15px 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .breadcrumb {
            background: transparent;
            padding: 0;
            margin: 0;
        }
        
        .control-bar {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .attendance-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .badge-present {
            background-color: #d4edda;
            color: #155724;
        }
        
        .badge-absent {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .badge-late {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .badge-excused {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .sticky-save {
            position: sticky;
            bottom: 20px;
            z-index: 100;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        
        .session-tabs .nav-link {
            padding: 8px 15px;
            font-weight: 500;
        }
        
        .session-tabs .nav-link.active {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="60" height="60">
                <circle cx="50" cy="50" r="45" fill="white"/>
                <text x="50" y="50" text-anchor="middle" fill="#7A091F" font-family="Arial" font-size="30" dy=".3em">ISPSC</text>
            </svg>
            <h4>Attendance System</h4>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php" class="sidebar-item">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="attendance.php" class="sidebar-item active">
                <i class="fas fa-clipboard-check"></i> Take Attendance
            </a>
            <a href="reports.php" class="sidebar-item">
                <i class="fas fa-chart-bar"></i> Reports
            </a>
            <a href="settings.php" class="sidebar-item">
                <i class="fas fa-cog"></i> Settings
            </a>
            <a href="../logout.php" class="sidebar-item">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Take Attendance</li>
                </ol>
            </nav>
            <div class="user-menu">
                <div class="me-3">
                    <span class="fw-bold"><?= htmlspecialchars($_SESSION['fullname']) ?></span>
                    <div class="small text-muted">Teacher</div>
                </div>
                <div class="avatar">
                    <?= substr($_SESSION['fullname'], 0, 1) ?>
                </div>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?= $success ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <!-- CSV Upload Alerts -->
        <?php if (isset($_SESSION['csv_upload_success']) && $_SESSION['csv_upload_success']): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?= $_SESSION['csv_upload_success'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['csv_upload_success']); endif; ?>
        
        <?php if (isset($_SESSION['csv_upload_error']) && $_SESSION['csv_upload_error']): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?= $_SESSION['csv_upload_error'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['csv_upload_error']); endif; ?>
        
        <div class="control-bar">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Select Class</label>
                    <select name="class_id" class="form-select" required>
                        <option value="">-- Select a class --</option>
                        <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['class_id'] ?>" <?= $class_id == $c['class_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['course_code']) ?> - 
                            <?= htmlspecialchars($c['course_name']) ?> 
                            (<?= htmlspecialchars($c['section']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <?php if ($class_id): ?>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Date</label>
                    <input type="date" name="date" class="form-control" value="<?= $date ?>">
                </div>
                
                <?php if ($class['class_type'] === 'lecture_lab'): ?>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Session Type</label>
                    <ul class="nav nav-pills session-tabs">
                        <li class="nav-item">
                            <a class="nav-link <?= $session_type === 'lecture' ? 'active' : '' ?>" 
                               href="?class_id=<?= $class_id ?>&date=<?= $date ?>&session_type=lecture">
                                Lecture
                            </a>
                        </li>
                        <li class="nav-item ms-2">
                            <a class="nav-link <?= $session_type === 'lab' ? 'active' : '' ?>" 
                               href="?class_id=<?= $class_id ?>&date=<?= $date ?>&session_type=lab">
                                Lab
                            </a>
                        </li>
                    </ul>
                </div>
                <?php endif; ?>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-sync me-2"></i> Load
                    </button>
                </div>
                <?php else: ?>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-arrow-right me-2"></i> Continue
                    </button>
                </div>
                <?php endif; ?>
            </form>
        </div>
        
        <?php if ($class_id): ?>
        <!-- CSV Upload Button -->
        <div class="mb-3">
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#csvUploadModal">
                <i class="fas fa-file-import me-2"></i> Upload Attendance CSV
            </button>
        </div>
        
        <div class="attendance-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="mb-0"><?= htmlspecialchars($class['course_code']) ?> - <?= htmlspecialchars($class['course_name']) ?></h3>
                    <p class="mb-0 text-muted">
                        Section <?= htmlspecialchars($class['section']) ?> | 
                        Year <?= $class['year_level'] ?> | 
                        <?= date('F j, Y', strtotime($date)) ?>
                        <?php if ($class['class_type'] === 'lecture_lab'): ?>
                         | <span class="fw-bold"><?= ucfirst($session_type) ?> Session</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="text-end">
                    <span class="badge bg-primary"><?= count($students) ?> students</span>
                </div>
            </div>
            
            <?php if (empty($students)): ?>
            <div class="alert alert-info text-center py-4">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>No students found in this class</h4>
                <p class="mb-0">Please add students to this class first</p>
            </div>
            <?php else: ?>
            <form method="POST">
                <input type="hidden" name="class_id" value="<?= $class_id ?>">
                <input type="hidden" name="date" value="<?= $date ?>">
                <input type="hidden" name="session_type" value="<?= $session_type ?>">
                
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Student Name</th>
                                <th>Status</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?= htmlspecialchars($student['student_number']) ?></td>
                                <td>
                                    <?= htmlspecialchars($student['last_name']) ?>, 
                                    <?= htmlspecialchars($student['first_name']) ?>
                                </td>
                                <td>
                                    <select name="attendance[<?= $student['student_id'] ?>][status]" 
                                            class="form-select status-select" required>
                                        <option value="Present" <?= $student['status'] === 'Present' ? 'selected' : '' ?>>Present</option>
                                        <option value="Absent" <?= $student['status'] === 'Absent' ? 'selected' : '' ?>>Absent</option>
                                        <option value="Late" <?= $student['status'] === 'Late' ? 'selected' : '' ?>>Late</option>
                                        <option value="Excused" <?= $student['status'] === 'Excused' ? 'selected' : '' ?>>Excused</option>
                                    </select>
                                </td>
                                <td>
                                    <input type="text" 
                                           name="attendance[<?= $student['student_id'] ?>][remarks]" 
                                           class="form-control" 
                                           value="<?= htmlspecialchars($student['remarks'] ?? '') ?>" 
                                           placeholder="Notes">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="sticky-save mt-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="text-muted">
                            <i class="fas fa-info-circle me-2"></i>
                            Changes will be saved immediately
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg px-4">
                            <i class="fas fa-save me-2"></i> Save Attendance
                        </button>
                    </div>
                </div>
            </form>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="attendance-card text-center py-5">
            <div class="mb-4">
                <i class="fas fa-clipboard-list fa-4x text-primary"></i>
            </div>
            <h3>Take Attendance</h3>
            <p class="text-muted mb-4">Select a class to begin taking attendance</p>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
            </a>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- CSV Upload Modal -->
    <div class="modal fade" id="csvUploadModal" tabindex="-1" aria-labelledby="csvUploadModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="csvUploadModalLabel">Upload Attendance CSV</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="save_attendance_csv.php" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="class_id" value="<?= $class_id ?>">
                        <input type="hidden" name="date" value="<?= $date ?>">
                        <input type="hidden" name="session_type" value="<?= $session_type ?>">
                        
                        <div class="alert alert-info">
                            <h6>CSV Format Requirements:</h6>
                            <ul class="mb-0">
                                <li>Required columns: Student ID, Status</li>
                                <li>Optional columns: Remarks</li>
                                <li>Status must be: Present, Absent, Late, or Excused</li>
                                <li><a href="sample_attendance.csv" download>Download sample CSV</a></li>
                            </ul>
                        </div>
                        
                        <div class="mb-3">
                            <label for="csv_file" class="form-label">Select CSV File</label>
                            <input class="form-control" type="file" id="csv_file" name="csv_file" accept=".csv" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Upload & Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize date picker
            flatpickr('input[type="date"]', {
                dateFormat: 'Y-m-d',
                defaultDate: '<?= $date ?>'
            });
            
            // Update badge colors when status changes
            document.querySelectorAll('.status-select').forEach(select => {
                select.addEventListener('change', function() {
                    const badgeClass = 'badge-' + this.value.toLowerCase();
                    const row = this.closest('tr');
                    
                    // Remove all status classes
                    row.classList.remove(
                        'table-success', 
                        'table-danger', 
                        'table-warning', 
                        'table-info'
                    );
                    
                    // Add appropriate class
                    if (this.value === 'Present') {
                        row.classList.add('table-success');
                    } else if (this.value === 'Absent') {
                        row.classList.add('table-danger');
                    } else if (this.value === 'Late') {
                        row.classList.add('table-warning');
                    } else if (this.value === 'Excused') {
                        row.classList.add('table-info');
                    }
                });
                
                // Trigger change event on load
                select.dispatchEvent(new Event('change'));
            });
        });
    </script>
</body>
</html>