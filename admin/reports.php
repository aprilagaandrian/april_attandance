<?php
require_once '../includes/config.php';
require_once '../includes/auth_check.php';

// Verify admin role
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Initialize filter variables
$class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$term_id = isset($_GET['term_id']) ? (int)$_GET['term_id'] : 0;
$school_year_id = isset($_GET['school_year_id']) ? (int)$_GET['school_year_id'] : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$student_search = isset($_GET['student_search']) ? trim($_GET['student_search']) : '';

// Prepare base query
$query = "SELECT 
            s.student_id, 
            s.student_number, 
            s.first_name, 
            s.last_name,
            c.course_code,
            c.course_name,
            c.section,
            t.term_name,
            sy.school_year,
            COUNT(CASE WHEN a.status = 'Present' THEN 1 END) AS present_count,
            COUNT(CASE WHEN a.status = 'Absent' THEN 1 END) AS absent_count,
            COUNT(CASE WHEN a.status = 'Late' THEN 1 END) AS late_count,
            COUNT(CASE WHEN a.status = 'Excused' THEN 1 END) AS excused_count,
            COUNT(a.attendance_id) AS total_days,
            (COUNT(CASE WHEN a.status = 'Present' THEN 1 END) / COUNT(a.attendance_id)) * 100 AS percentage
          FROM students s
          JOIN classes c ON s.class_id = c.class_id
          JOIN terms t ON c.term_id = t.term_id
          JOIN school_years sy ON c.school_year_id = sy.year_id
          LEFT JOIN attendance a ON s.student_id = a.student_id AND a.class_id = c.class_id";

// Add conditions based on filters
$conditions = [];
$params = [];

if ($class_id > 0) {
    $conditions[] = "c.class_id = ?";
    $params[] = $class_id;
}

if ($term_id > 0) {
    $conditions[] = "c.term_id = ?";
    $params[] = $term_id;
}

if ($school_year_id > 0) {
    $conditions[] = "c.school_year_id = ?";
    $params[] = $school_year_id;
}

if (!empty($date_from) && !empty($date_to)) {
    $conditions[] = "a.date BETWEEN ? AND ?";
    $params[] = $date_from;
    $params[] = $date_to;
} elseif (!empty($date_from)) {
    $conditions[] = "a.date >= ?";
    $params[] = $date_from;
} elseif (!empty($date_to)) {
    $conditions[] = "a.date <= ?";
    $params[] = $date_to;
}

if (!empty($student_search)) {
    $conditions[] = "(s.first_name LIKE ? OR s.last_name LIKE ? OR s.student_number LIKE ?)";
    $search_term = "%$student_search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

// Build final query
if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " GROUP BY s.student_id, c.class_id, t.term_id, sy.year_id
            ORDER BY sy.school_year DESC, t.term_name, c.course_code, s.last_name, s.first_name";

// Execute query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$report_data = $stmt->fetchAll();

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_report_' . date('Ymd_His') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV headers
    fputcsv($output, [
        'Student ID', 
        'First Name', 
        'Last Name',
        'Course Code',
        'Course Name',
        'Section',
        'Term',
        'School Year',
        'Present',
        'Absent',
        'Late',
        'Excused',
        'Total Days',
        'Percentage'
    ]);
    
    // CSV data
    foreach ($report_data as $row) {
        fputcsv($output, [
            $row['student_number'],
            $row['first_name'],
            $row['last_name'],
            $row['course_code'],
            $row['course_name'],
            $row['section'],
            $row['term_name'],
            $row['school_year'],
            $row['present_count'],
            $row['absent_count'],
            $row['late_count'],
            $row['excused_count'],
            $row['total_days'],
            number_format($row['percentage'], 2) . '%'
        ]);
    }
    
    fclose($output);
    exit;
}

// Fetch data for dropdowns
$classes = $pdo->query("SELECT * FROM classes ORDER BY course_code")->fetchAll();
$terms = $pdo->query("SELECT * FROM terms")->fetchAll();
$school_years = $pdo->query("SELECT * FROM school_years ORDER BY school_year DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Reports | ISPSC Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        :root {
            --primary: #7A091F;
            --secondary: #5a0718;
            --light: #f8f9fa;
            --dark: #343a40;
            --light-maroon: #f8e6ea;
            --sidebar-width: 250px;
        }
        
        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        /* Sidebar */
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
            transition: all 0.3s;
        }
        
        .sidebar-brand {
            padding: 20px 15px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-brand img {
            height: 60px;
            margin-bottom: 10px;
        }
        
        .sidebar-brand h4 {
            color: white;
            font-weight: 700;
            font-size: 1.2rem;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .sidebar-item {
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            display: block;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        
        .sidebar-item:hover, .sidebar-item.active {
            background-color: var(--secondary);
            color: white;
            border-left: 4px solid white;
        }
        
        .sidebar-item i {
            margin-right: 10px;
            width: 24px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: all 0.3s;
        }
        
        /* Topbar */
        .topbar {
            background-color: white;
            padding: 15px 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }
        
        .user-menu {
            display: flex;
            align-items: center;
        }
        
        .user-info {
            margin-right: 15px;
            text-align: right;
        }
        
        .user-name {
            font-weight: 600;
            margin: 0;
        }
        
        .user-role {
            font-size: 0.85rem;
            color: var(--secondary);
            margin: 0;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            padding: 20px;
            display: flex;
            align-items: center;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.5rem;
        }
        
        .stat-content {
            flex: 1;
        }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0;
            color: var(--primary);
        }
        
        .stat-title {
            font-size: 0.9rem;
            color: var(--dark);
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Dashboard Sections */
        .dashboard-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary);
            margin: 0;
        }
        
        /* Activity List */
        .activity-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--light-maroon);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 600;
            margin: 0 0 5px 0;
        }
        
        .activity-meta {
            font-size: 0.85rem;
            color: #777;
        }
        
        .activity-time {
            color: var(--primary);
            font-weight: 600;
            font-size: 0.8rem;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .action-card {
            background: white;
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 20px 15px;
            text-align: center;
            transition: all 0.3s;
            color: var(--dark);
            text-decoration: none;
        }
        
        .action-card:hover {
            background-color: var(--primary);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(122, 9, 31, 0.2);
        }
        
        .action-icon {
            font-size: 1.8rem;
            margin-bottom: 10px;
            color: var(--primary);
        }
        
        .action-card:hover .action-icon {
            color: white;
        }
        
        .action-title {
            font-weight: 600;
            font-size: 0.9rem;
            margin: 0;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
                overflow: hidden;
            }
            
            .sidebar-brand h4, .sidebar-item span {
                display: none;
            }
            
            .sidebar-item {
                text-align: center;
                padding: 15px 10px;
            }
            
            .sidebar-item i {
                margin-right: 0;
                font-size: 1.2rem;
            }
            
            .main-content {
                margin-left: 70px;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                padding: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .topbar {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .user-menu {
                margin-top: 10px;
            }
        }
        
        /* Report Filter Section */
        .filter-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .filter-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .filter-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary);
            margin: 0;
        }
        
        .filter-form .row {
            margin-bottom: 15px;
        }
        
        .date-range-container {
            display: flex;
            gap: 15px;
        }
        
        .date-range-container .form-group {
            flex: 1;
        }
        
        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        .table th {
            background-color: var(--primary);
            color: white;
        }
        
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(122, 9, 31, 0.03);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(122, 9, 31, 0.08);
        }
        
        .badge-present {
            background-color: #28a745;
        }
        
        .badge-absent {
            background-color: #dc3545;
        }
        
        .badge-late {
            background-color: #ffc107;
            color: #212529;
        }
        
        .badge-excused {
            background-color: #17a2b8;
        }
        
        .percentage-cell {
            font-weight: 600;
        }
        
        .percentage-high {
            color: #28a745;
        }
        
        .percentage-medium {
            color: #ffc107;
        }
        
        .percentage-low {
            color: #dc3545;
        }
        
        .export-btn {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .export-btn:hover {
            background-color: var(--secondary);
            transform: translateY(-2px);
        }
        
        .no-results {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        .no-results i {
            font-size: 3rem;
            color: #6c757d;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <!-- ISPSC Logo -->
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="60" height="60">
                <circle cx="50" cy="50" r="45" fill="white"/>
                <text x="50" y="50" text-anchor="middle" fill="#7A091F" font-family="Arial" font-size="30" dy=".3em">ISPSC</text>
            </svg>
            <h4>Attendance System</h4>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php" class="sidebar-item">
                <i class="fas fa-home"></i> <span>Dashboard</span>
            </a>
            <a href="manage_users.php" class="sidebar-item">
                <i class="fas fa-users"></i> <span>Manage Users</span>
            </a>
            <a href="manage_classes.php" class="sidebar-item">
                <i class="fas fa-book"></i> <span>Manage Classes</span>
            </a>
            <a href="manage_students.php" class="sidebar-item">
                <i class="fas fa-user-graduate"></i> <span>Manage Students</span>
            </a>
            <a href="reports.php" class="sidebar-item active">
                <i class="fas fa-chart-bar"></i> <span>Reports</span>
            </a>
            <a href="settings.php" class="sidebar-item">
                <i class="fas fa-cog"></i> <span>Settings</span>
            </a>
            <a href="../logout.php" class="sidebar-item">
                <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar">
            <h1 class="page-title">Attendance Reports</h1>
            <div class="user-menu">
                <div class="user-info">
                    <p class="user-name"><?php echo htmlspecialchars($_SESSION['fullname']); ?></p>
                    <p class="user-role">Administrator</p>
                </div>
                <div class="avatar">
                    <?php echo substr($_SESSION['fullname'], 0, 1); ?>
                </div>
            </div>
        </div>
        
        <!-- Report Filter Section -->
        <div class="filter-section">
            <div class="filter-header">
                <h3 class="filter-title">Report Filters</h3>
            </div>
            
            <form method="GET" class="filter-form">
                <div class="row">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label class="form-label">Class</label>
                            <select name="class_id" class="form-select">
                                <option value="">All Classes</option>
                                <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['class_id'] ?>" <?= $class_id == $class['class_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['course_code'] . ' - ' . $class['course_name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label class="form-label">Term</label>
                            <select name="term_id" class="form-select">
                                <option value="">All Terms</option>
                                <?php foreach ($terms as $term): ?>
                                <option value="<?= $term['term_id'] ?>" <?= $term_id == $term['term_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($term['term_name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label class="form-label">School Year</label>
                            <select name="school_year_id" class="form-select">
                                <option value="">All Years</option>
                                <?php foreach ($school_years as $year): ?>
                                <option value="<?= $year['year_id'] ?>" <?= $school_year_id == $year['year_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($year['school_year']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label class="form-label">Date Range</label>
                            <div class="date-range-container">
                                <div class="form-group">
                                    <input type="date" class="form-control" name="date_from" 
                                           value="<?= htmlspecialchars($date_from) ?>" 
                                           placeholder="From">
                                </div>
                                <div class="form-group">
                                    <input type="date" class="form-control" name="date_to" 
                                           value="<?= htmlspecialchars($date_to) ?>" 
                                           placeholder="To">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label class="form-label">Search Student</label>
                            <input type="text" class="form-control" name="student_search" 
                                   value="<?= htmlspecialchars($student_search) ?>" 
                                   placeholder="Name or ID">
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-filter me-2"></i> Apply Filters
                    </button>
                    
                    <?php if (!empty($report_data)): ?>
                    <a href="<?= 
                        htmlspecialchars(
                            '?export=csv' . 
                            ($class_id ? '&class_id='.$class_id : '') . 
                            ($term_id ? '&term_id='.$term_id : '') . 
                            ($school_year_id ? '&school_year_id='.$school_year_id : '') . 
                            ($date_from ? '&date_from='.$date_from : '') . 
                            ($date_to ? '&date_to='.$date_to : '') . 
                            ($student_search ? '&student_search='.urlencode($student_search) : '')
                        ) 
                    ?>" class="export-btn">
                        <i class="fas fa-file-export me-1"></i> Export to CSV
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Report Results -->
        <div class="dashboard-section">
            <div class="section-header">
                <h3 class="section-title">Attendance Summary</h3>
                <div class="text-muted">
                    <?= count($report_data) ?> records found
                </div>
            </div>
            
            <?php if (empty($report_data)): ?>
            <div class="no-results">
                <i class="fas fa-chart-pie"></i>
                <h4>No attendance records found</h4>
                <p>Try adjusting your filters to see results</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Course</th>
                            <th>Section</th>
                            <th>Term</th>
                            <th>Year</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Late</th>
                            <th>Excused</th>
                            <th>Total</th>
                            <th>Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['student_number']) ?></td>
                            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td><?= htmlspecialchars($row['course_code'] . ': ' . $row['course_name']) ?></td>
                            <td><?= htmlspecialchars($row['section']) ?></td>
                            <td><?= htmlspecialchars($row['term_name']) ?></td>
                            <td><?= htmlspecialchars($row['school_year']) ?></td>
                            <td><span class="badge badge-present"><?= $row['present_count'] ?></span></td>
                            <td><span class="badge badge-absent"><?= $row['absent_count'] ?></span></td>
                            <td><span class="badge badge-late"><?= $row['late_count'] ?></span></td>
                            <td><span class="badge badge-excused"><?= $row['excused_count'] ?></span></td>
                            <td><strong><?= $row['total_days'] ?></strong></td>
                            <td class="percentage-cell 
                                <?php 
                                    if ($row['percentage'] >= 80) echo 'percentage-high';
                                    elseif ($row['percentage'] >= 60) echo 'percentage-medium';
                                    else echo 'percentage-low';
                                ?>">
                                <?= number_format($row['percentage'], 2) ?>%
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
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
            
            // Auto-focus on first input if filter form is empty
            const hasFilters = <?= 
                ($class_id || $term_id || $school_year_id || $date_from || $date_to || $student_search) ? 'true' : 'false' 
            ?>;
            
            if (!hasFilters) {
                document.querySelector('select[name="class_id"]').focus();
            }
        });
    </script>
</body>
</html>