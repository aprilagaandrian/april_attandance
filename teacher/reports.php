<?php
require_once '../includes/config.php';
require_once '../includes/auth_check.php';

// Verify teacher role
if ($_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Fetch teacher's classes
$stmt = $pdo->prepare("SELECT * FROM classes WHERE assigned_teacher_id = ?");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();

// Default values
$selected_class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$term_id = isset($_GET['term_id']) ? (int)$_GET['term_id'] : 0;
$school_year_id = isset($_GET['school_year_id']) ? (int)$_GET['school_year_id'] : 0;

// Fetch terms and school years for dropdowns
$terms = $pdo->query("SELECT * FROM terms")->fetchAll();
$school_years = $pdo->query("SELECT * FROM school_years")->fetchAll();

// Initialize report data
$report_data = [];
$class_info = [];

// Generate report if class is selected
if ($selected_class_id) {
    // Validate class access
    $stmt = $pdo->prepare("SELECT * FROM classes 
                          WHERE class_id = ? AND assigned_teacher_id = ?");
    $stmt->execute([$selected_class_id, $teacher_id]);
    $class_info = $stmt->fetch();
    
    if ($class_info) {
        // FIXED: Use distinct parameters for the two class_id conditions
        $query = "SELECT 
                    s.student_id,
                    s.student_number,
                    s.first_name,
                    s.last_name,
                    COUNT(a.attendance_id) AS total_classes,
                    SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present_count,
                    SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) AS absent_count,
                    SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) AS late_count,
                    SUM(CASE WHEN a.status = 'Excused' THEN 1 ELSE 0 END) AS excused_count
                FROM students s
                LEFT JOIN attendance a ON a.student_id = s.student_id 
                    AND a.class_id = :class_id1
                    AND a.date BETWEEN :start_date AND :end_date
                WHERE s.class_id = :class_id2
                GROUP BY s.student_id
                ORDER BY s.last_name, s.first_name";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            'class_id1' => $selected_class_id,
            'class_id2' => $selected_class_id,
            'start_date' => $start_date,
            'end_date' => $end_date
        ]);
        $report_data = $stmt->fetchAll();
    }
}

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $selected_class_id && $class_info) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_report_'.$class_info['course_code'].'_'.date('Ymd').'.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV headers
    fputcsv($output, [
        'Student ID', 
        'Last Name', 
        'First Name', 
        'Present', 
        'Absent', 
        'Late', 
        'Excused', 
        'Total Classes'
    ]);
    
    // CSV data
    foreach ($report_data as $row) {
        fputcsv($output, [
            $row['student_number'],
            $row['last_name'],
            $row['first_name'],
            $row['present_count'],
            $row['absent_count'],
            $row['late_count'],
            $row['excused_count'],
            $row['total_classes']
        ]);
    }
    
    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Reports | ISPSC Attendance</title>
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
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .report-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .summary-box {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .summary-title {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 5px;
        }
        
        .summary-value {
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .summary-present { color: #28a745; }
        .summary-absent { color: #dc3545; }
        .summary-late { color: #ffc107; }
        .summary-excused { color: #17a2b8; }
        
        .attendance-badge {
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
        
        .progress {
            height: 10px;
            margin-top: 5px;
        }
        
        .progress-bar-present { background-color: #28a745; }
        .progress-bar-absent { background-color: #dc3545; }
        .progress-bar-late { background-color: #ffc107; }
        .progress-bar-excused { background-color: #17a2b8; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .filter-form .row {
            margin-bottom: 15px;
        }
        
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .report-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary);
            margin: 0;
        }
        
        .date-range {
            font-size: 1rem;
            color: #6c757d;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 15px;
            }
            
            .sidebar {
                width: 0;
                overflow: hidden;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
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
            <a href="attendance.php" class="sidebar-item">
                <i class="fas fa-clipboard-check"></i> Take Attendance
            </a>
            <a href="reports.php" class="sidebar-item active">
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
                    <li class="breadcrumb-item active">Reports</li>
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
        
        <div class="control-bar">
            <form method="GET" class="filter-form">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Select Class</label>
                        <select name="class_id" class="form-select" required>
                            <option value="">-- Select a class --</option>
                            <?php foreach ($classes as $c): ?>
                            <option value="<?= $c['class_id'] ?>" <?= $selected_class_id == $c['class_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['course_code']) ?> - 
                                <?= htmlspecialchars($c['course_name']) ?> 
                                (<?= htmlspecialchars($c['section']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Term</label>
                        <select name="term_id" class="form-select">
                            <option value="0">All Terms</option>
                            <?php foreach ($terms as $t): ?>
                            <option value="<?= $t['term_id'] ?>" <?= $term_id == $t['term_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['term_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">School Year</label>
                        <select name="school_year_id" class="form-select">
                            <option value="0">All Years</option>
                            <?php foreach ($school_years as $y): ?>
                            <option value="<?= $y['year_id'] ?>" <?= $school_year_id == $y['year_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($y['school_year']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter me-2"></i> Apply
                        </button>
                    </div>
                </div>
                
                <?php if ($selected_class_id): ?>
                <div class="row g-3 mt-2">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Start Date</label>
                        <input type="date" name="start_date" class="form-control" value="<?= $start_date ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">End Date</label>
                        <input type="date" name="end_date" class="form-control" value="<?= $end_date ?>">
                    </div>
                    
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-outline-primary w-100">
                            <i class="fas fa-sync me-2"></i> Update Dates
                        </button>
                    </div>
                    
                    <div class="col-md-3 d-flex align-items-end">
                        <a href="?class_id=<?= $selected_class_id ?>&export=csv&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>"
                           class="btn btn-success w-100">
                            <i class="fas fa-file-export me-2"></i> Export CSV
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </form>
        </div>
        
        <?php if ($selected_class_id && $class_info): ?>
        <div class="report-card">
            <div class="report-header">
                <div>
                    <h2 class="report-title"><?= htmlspecialchars($class_info['course_code']) ?> - <?= htmlspecialchars($class_info['course_name']) ?></h2>
                    <p class="mb-0 text-muted">
                        Section <?= htmlspecialchars($class_info['section']) ?> | 
                        Year <?= $class_info['year_level'] ?>
                    </p>
                </div>
                <div class="text-end">
                    <div class="date-range">
                        <i class="fas fa-calendar me-2"></i>
                        <?= date('M j, Y', strtotime($start_date)) ?> - <?= date('M j, Y', strtotime($end_date)) ?>
                    </div>
                    <span class="badge bg-primary"><?= count($report_data) ?> students</span>
                </div>
            </div>
            
            <?php if (!empty($report_data)): ?>
            <!-- Summary Statistics -->
            <?php
            $total_present = 0;
            $total_absent = 0;
            $total_late = 0;
            $total_excused = 0;
            $total_classes = 0;
            
            foreach ($report_data as $row) {
                $total_present += $row['present_count'];
                $total_absent += $row['absent_count'];
                $total_late += $row['late_count'];
                $total_excused += $row['excused_count'];
                $total_classes += $row['total_classes'];
            }
            
            $attendance_rate = $total_classes > 0 ? round(($total_present / $total_classes) * 100, 1) : 0;
            ?>
            
            <div class="stats-grid">
                <div class="summary-box">
                    <div class="summary-title">Total Classes</div>
                    <div class="summary-value"><?= $total_classes ?></div>
                </div>
                
                <div class="summary-box">
                    <div class="summary-title">Overall Attendance Rate</div>
                    <div class="summary-value"><?= $attendance_rate ?>%</div>
                    <div class="progress">
                        <div class="progress-bar bg-success" role="progressbar" 
                             style="width: <?= $attendance_rate ?>%" 
                             aria-valuenow="<?= $attendance_rate ?>" 
                             aria-valuemin="0" 
                             aria-valuemax="100"></div>
                    </div>
                </div>
                
                <div class="summary-box">
                    <div class="summary-title">Present</div>
                    <div class="summary-value summary-present"><?= $total_present ?></div>
                    <div class="progress">
                        <div class="progress-bar progress-bar-present" role="progressbar" 
                             style="width: <?= $total_classes > 0 ? round(($total_present / $total_classes) * 100) : 0 ?>%" 
                             aria-valuenow="<?= $total_present ?>" 
                             aria-valuemin="0" 
                             aria-valuemax="<?= $total_classes ?>"></div>
                    </div>
                </div>
                
                <div class="summary-box">
                    <div class="summary-title">Absent</div>
                    <div class="summary-value summary-absent"><?= $total_absent ?></div>
                    <div class="progress">
                        <div class="progress-bar progress-bar-absent" role="progressbar" 
                             style="width: <?= $total_classes > 0 ? round(($total_absent / $total_classes) * 100) : 0 ?>%" 
                             aria-valuenow="<?= $total_absent ?>" 
                             aria-valuemin="0" 
                             aria-valuemax="<?= $total_classes ?>"></div>
                    </div>
                </div>
                
                <div class="summary-box">
                    <div class="summary-title">Late</div>
                    <div class="summary-value summary-late"><?= $total_late ?></div>
                    <div class="progress">
                        <div class="progress-bar progress-bar-late" role="progressbar" 
                             style="width: <?= $total_classes > 0 ? round(($total_late / $total_classes) * 100) : 0 ?>%" 
                             aria-valuenow="<?= $total_late ?>" 
                             aria-valuemin="0" 
                             aria-valuemax="<?= $total_classes ?>"></div>
                    </div>
                </div>
                
                <div class="summary-box">
                    <div class="summary-title">Excused</div>
                    <div class="summary-value summary-excused"><?= $total_excused ?></div>
                    <div class="progress">
                        <div class="progress-bar progress-bar-excused" role="progressbar" 
                             style="width: <?= $total_classes > 0 ? round(($total_excused / $total_classes) * 100) : 0 ?>%" 
                             aria-valuenow="<?= $total_excused ?>" 
                             aria-valuemin="0" 
                             aria-valuemax="<?= $total_classes ?>"></div>
                    </div>
                </div>
            </div>
            
            <!-- Student Attendance Table -->
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th class="text-center">Present</th>
                            <th class="text-center">Absent</th>
                            <th class="text-center">Late</th>
                            <th class="text-center">Excused</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Attendance %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $student): ?>
                        <?php 
                        $attendance_percent = $student['total_classes'] > 0 
                            ? round(($student['present_count'] / $student['total_classes']) * 100, 1) 
                            : 0;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($student['student_number']) ?></td>
                            <td>
                                <?= htmlspecialchars($student['last_name']) ?>, 
                                <?= htmlspecialchars($student['first_name']) ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-success"><?= $student['present_count'] ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-danger"><?= $student['absent_count'] ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-warning text-dark"><?= $student['late_count'] ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info"><?= $student['excused_count'] ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary"><?= $student['total_classes'] ?></span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="me-2"><?= $attendance_percent ?>%</div>
                                    <div class="progress w-100" style="height: 10px;">
                                        <div class="progress-bar bg-<?= $attendance_percent > 80 ? 'success' : ($attendance_percent > 60 ? 'warning' : 'danger') ?>" 
                                             role="progressbar" 
                                             style="width: <?= $attendance_percent ?>%" 
                                             aria-valuenow="<?= $attendance_percent ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100"></div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="alert alert-info text-center py-4">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>No attendance records found</h4>
                <p class="mb-0">There are no attendance records for the selected class and date range</p>
            </div>
            <?php endif; ?>
        </div>
        <?php elseif ($selected_class_id && !$class_info): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i> 
            You don't have access to this class or it doesn't exist.
        </div>
        <?php else: ?>
        <div class="report-card text-center py-5">
            <div class="mb-4">
                <i class="fas fa-chart-pie fa-4x text-primary"></i>
            </div>
            <h3>Attendance Reports</h3>
            <p class="text-muted mb-4">Select a class to view attendance reports</p>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
            </a>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize date pickers
            flatpickr('input[type="date"]', {
                dateFormat: 'Y-m-d',
                allowInput: true
            });
            
            // Update badge colors when status changes
            document.querySelectorAll('.status-select').forEach(select => {
                select.addEventListener('change', function() {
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