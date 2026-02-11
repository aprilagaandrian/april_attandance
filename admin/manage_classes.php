<?php
require_once '../includes/config.php';
require_once '../includes/auth_check.php';

// Verify admin role
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle form submissions
$error = '';
$success = '';

// Add new class
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_class'])) {
    $course_code = trim($_POST['course_code']);
    $course_name = trim($_POST['course_name']);
    $section = trim($_POST['section']);
    $year_level = (int)$_POST['year_level'];
    $term_id = (int)$_POST['term_id'];
    $school_year_id = (int)$_POST['school_year_id'];
    $class_type = $_POST['class_type'];
    $assigned_teacher_id = (int)$_POST['assigned_teacher_id'];
    
    // Validation
    if (empty($course_code)) {
        $error = "Course code is required";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO classes (course_code, course_name, section, year_level, term_id, school_year_id, class_type, assigned_teacher_id) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$course_code, $course_name, $section, $year_level, $term_id, $school_year_id, $class_type, $assigned_teacher_id]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Class added successfully";
            } else {
                $error = "Failed to add class";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Update class
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_class'])) {
    $class_id = (int)$_POST['class_id'];
    $course_code = trim($_POST['course_code']);
    $course_name = trim($_POST['course_name']);
    $section = trim($_POST['section']);
    $year_level = (int)$_POST['year_level'];
    $term_id = (int)$_POST['term_id'];
    $school_year_id = (int)$_POST['school_year_id'];
    $class_type = $_POST['class_type'];
    $assigned_teacher_id = (int)$_POST['assigned_teacher_id'];
    
    // Validation
    if (empty($course_code)) {
        $error = "Course code is required";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE classes SET 
                course_code = ?, 
                course_name = ?, 
                section = ?, 
                year_level = ?, 
                term_id = ?, 
                school_year_id = ?, 
                class_type = ?, 
                assigned_teacher_id = ?
                WHERE class_id = ?");
            
            $stmt->execute([
                $course_code,
                $course_name,
                $section,
                $year_level,
                $term_id,
                $school_year_id,
                $class_type,
                $assigned_teacher_id,
                $class_id
            ]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Class updated successfully";
            } else {
                $error = "No changes made or class not found";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Delete class
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $class_id = (int)$_GET['id'];
    
    try {
        // Check if class has attendance records
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE class_id = ?");
        $stmt->execute([$class_id]);
        $attendance_count = $stmt->fetchColumn();
        
        if ($attendance_count > 0) {
            $error = "Cannot delete class with attendance records";
        } else {
            $stmt = $pdo->prepare("DELETE FROM classes WHERE class_id = ?");
            $stmt->execute([$class_id]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Class deleted successfully";
            } else {
                $error = "Failed to delete class";
            }
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Fetch classes with related data
$query = "SELECT c.*, t.term_name, sy.school_year, u.fullname AS teacher_name 
          FROM classes c
          JOIN terms t ON c.term_id = t.term_id
          JOIN school_years sy ON c.school_year_id = sy.year_id
          JOIN users u ON c.assigned_teacher_id = u.user_id";

// Apply search filter if present
$search = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = trim($_GET['search']);
    $query .= " WHERE c.course_code LIKE :search OR c.course_name LIKE :search OR c.section LIKE :search";
}

$query .= " ORDER BY c.class_id DESC";

// Prepare and execute query
$stmt = $pdo->prepare($query);
if (!empty($search)) {
    $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
}
$stmt->execute();
$classes = $stmt->fetchAll();

// Fetch terms and school years for dropdowns
$terms = $pdo->query("SELECT * FROM terms")->fetchAll();
$school_years = $pdo->query("SELECT * FROM school_years")->fetchAll();
$teachers = $pdo->query("SELECT * FROM users WHERE role = 'teacher'")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Classes | ISPSC Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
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
        
        /* Custom table styles */
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .table-header {
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: white;
        }
        
        .search-form {
            display: flex;
            gap: 10px;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: var(--primary);
        }
        
        .table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .table-hover tbody tr:hover {
            background-color: #f1f1f1;
        }
        
        .badge-lecture {
            background-color: #6f42c1;
        }
        
        .badge-lab {
            background-color: #20c997;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .btn-icon {
            padding: 5px 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-view {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-edit {
            background-color: #17a2b8;
            color: white;
        }
        
        .btn-delete {
            background-color: #dc3545;
            color: white;
        }
        
        .btn-view:hover, .btn-edit:hover, .btn-delete:hover {
            opacity: 0.9;
        }
        
        .modal-header {
            background-color: var(--primary);
            color: white;
        }
        
        .modal-title {
            font-weight: 600;
        }
        
        .required::after {
            content: " *";
            color: #dc3545;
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
            <a href="manage_classes.php" class="sidebar-item active">
                <i class="fas fa-book"></i> <span>Manage Classes</span>
            </a>
            <a href="manage_students.php" class="sidebar-item">
                <i class="fas fa-user-graduate"></i> <span>Manage Students</span>
            </a>
            <a href="reports.php" class="sidebar-item">
                <i class="fas fa-chart-bar"></i> <span>Reports</span>
            </a>
            <a href="settings.php" class="sidebar-item">
                <i class="fas fa-cog"></i> <span>Settings</span>
            </a>
            <a href="clear_data.php" class="sidebar-item">
                 <i class="fas fa-trash-restore"></i> <span>Reset Database</span>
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
            <h1 class="page-title">Manage Classes</h1>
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
        
        <!-- Alerts for success/error messages -->
        <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <div class="table-container">
            <div class="table-header">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addClassModal">
                    <i class="fas fa-plus me-2"></i> Add New Class
                </button>
                
                <form method="GET" class="search-form">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Search classes..." 
                               value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                        <button class="btn btn-outline-secondary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                        <?php if (!empty($search)): ?>
                        <a href="manage_classes.php" class="btn btn-outline-danger">
                            <i class="fas fa-times"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Section</th>
                            <th>Year Level</th>
                            <th>Term</th>
                            <th>School Year</th>
                            <th>Type</th>
                            <th>Teacher</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($classes)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">No classes found</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($classes as $class): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($class['course_code']); ?></td>
                                <td><?php echo htmlspecialchars($class['course_name']); ?></td>
                                <td><?php echo htmlspecialchars($class['section']); ?></td>
                                <td><?php echo htmlspecialchars($class['year_level']); ?></td>
                                <td><?php echo htmlspecialchars($class['term_name']); ?></td>
                                <td><?php echo htmlspecialchars($class['school_year']); ?></td>
                                <td>
                                    <?php 
                                    $type = $class['class_type'];
                                    $badge_class = ($type === 'lecture') ? 'bg-primary' : 'bg-info';
                                    echo '<span class="badge ' . $badge_class . '">' . 
                                         htmlspecialchars(ucfirst(str_replace('_', ' ', $type))) . 
                                         '</span>';
                                    ?>
                                </td>
                                <td><?php echo htmlspecialchars($class['teacher_name']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="btn btn-sm btn-icon btn-view" 
                                                data-bs-toggle="modal" data-bs-target="#viewClassModal"
                                                data-classid="<?php echo $class['class_id']; ?>"
                                                data-coursecode="<?php echo htmlspecialchars($class['course_code']); ?>"
                                                data-coursename="<?php echo htmlspecialchars($class['course_name']); ?>"
                                                data-section="<?php echo htmlspecialchars($class['section']); ?>"
                                                data-yearlevel="<?php echo $class['year_level']; ?>"
                                                data-term="<?php echo htmlspecialchars($class['term_name']); ?>"
                                                data-schoolyear="<?php echo htmlspecialchars($class['school_year']); ?>"
                                                data-classtype="<?php echo htmlspecialchars($class['class_type']); ?>"
                                                data-teacher="<?php echo htmlspecialchars($class['teacher_name']); ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-icon btn-edit" 
                                                data-bs-toggle="modal" data-bs-target="#editClassModal"
                                                data-classid="<?= $class['class_id'] ?>"
                                                data-coursecode="<?= htmlspecialchars($class['course_code']) ?>"
                                                data-coursename="<?= htmlspecialchars($class['course_name']) ?>"
                                                data-section="<?= htmlspecialchars($class['section']) ?>"
                                                data-yearlevel="<?= $class['year_level'] ?>"
                                                data-termid="<?= $class['term_id'] ?>"
                                                data-schoolyearid="<?= $class['school_year_id'] ?>"
                                                data-classtype="<?= htmlspecialchars($class['class_type']) ?>"
                                                data-assignedteacherid="<?= $class['assigned_teacher_id'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="manage_classes.php?action=delete&id=<?php echo $class['class_id']; ?>" 
                                           class="btn btn-sm btn-icon btn-delete" 
                                           title="Delete"
                                           onclick="return confirm('Are you sure you want to delete this class?');">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Class Modal -->
    <div class="modal fade" id="addClassModal" tabindex="-1" aria-labelledby="addClassModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addClassModalLabel">Add New Class</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="manage_classes.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="course_code" class="form-label required">Course Code</label>
                            <input type="text" class="form-control" id="course_code" name="course_code" required>
                        </div>
                        <div class="mb-3">
                            <label for="course_name" class="form-label required">Course Name</label>
                            <input type="text" class="form-control" id="course_name" name="course_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="section" class="form-label required">Section</label>
                            <input type="text" class="form-control" id="section" name="section" required>
                        </div>
                        <div class="mb-3">
                            <label for="year_level" class="form-label required">Year Level</label>
                            <select class="form-select" id="year_level" name="year_level" required>
                                <option value="1">1st Year</option>
                                <option value="2">2nd Year</option>
                                <option value="3">3rd Year</option>
                                <option value="4">4th Year</option>
                            </select>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="term_id" class="form-label required">Term</label>
                                <select class="form-select" id="term_id" name="term_id" required>
                                    <?php foreach ($terms as $term): ?>
                                    <option value="<?php echo $term['term_id']; ?>">
                                        <?php echo htmlspecialchars($term['term_name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="school_year_id" class="form-label required">School Year</label>
                                <select class="form-select" id="school_year_id" name="school_year_id" required>
                                    <?php foreach ($school_years as $year): ?>
                                    <option value="<?php echo $year['year_id']; ?>">
                                        <?php echo htmlspecialchars($year['school_year']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="class_type" class="form-label required">Class Type</label>
                            <select class="form-select" id="class_type" name="class_type" required>
                                <option value="lecture">Lecture</option>
                                <option value="lecture_lab">Lecture + Lab</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="assigned_teacher_id" class="form-label required">Assigned Teacher</label>
                            <select class="form-select" id="assigned_teacher_id" name="assigned_teacher_id" required>
                                <?php foreach ($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['user_id']; ?>">
                                    <?php echo htmlspecialchars($teacher['fullname']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_class" class="btn btn-primary">Save Class</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Class Modal -->
    <div class="modal fade" id="editClassModal" tabindex="-1" aria-labelledby="editClassModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editClassModalLabel">Edit Class</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="manage_classes.php">
                    <input type="hidden" name="class_id" id="edit_class_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label required">Course Code</label>
                            <input type="text" class="form-control" name="course_code" id="edit_course_code" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Course Name</label>
                            <input type="text" class="form-control" name="course_name" id="edit_course_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Section</label>
                            <input type="text" class="form-control" name="section" id="edit_section" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Year Level</label>
                            <select class="form-select" name="year_level" id="edit_year_level" required>
                                <option value="1">1st Year</option>
                                <option value="2">2nd Year</option>
                                <option value="3">3rd Year</option>
                                <option value="4">4th Year</option>
                            </select>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label required">Term</label>
                                <select class="form-select" name="term_id" id="edit_term_id" required>
                                    <?php foreach ($terms as $term): ?>
                                    <option value="<?php echo $term['term_id']; ?>">
                                        <?php echo htmlspecialchars($term['term_name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">School Year</label>
                                <select class="form-select" name="school_year_id" id="edit_school_year_id" required>
                                    <?php foreach ($school_years as $year): ?>
                                    <option value="<?php echo $year['year_id']; ?>">
                                        <?php echo htmlspecialchars($year['school_year']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Class Type</label>
                            <select class="form-select" name="class_type" id="edit_class_type" required>
                                <option value="lecture">Lecture</option>
                                <option value="lecture_lab">Lecture + Lab</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Assigned Teacher</label>
                            <select class="form-select" name="assigned_teacher_id" id="edit_assigned_teacher_id" required>
                                <?php foreach ($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['user_id']; ?>">
                                    <?php echo htmlspecialchars($teacher['fullname']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_class" class="btn btn-primary">Update Class</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Class Details Modal -->
    <div class="modal fade" id="viewClassModal" tabindex="-1" aria-labelledby="viewClassModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewClassModalLabel">Class Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">Course Code:</div>
                        <div class="col-md-8" id="viewCourseCode"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">Course Name:</div>
                        <div class="col-md-8" id="viewCourseName"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">Section:</div>
                        <div class="col-md-8" id="viewSection"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">Year Level:</div>
                        <div class="col-md-8" id="viewYearLevel"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">Term:</div>
                        <div class="col-md-8" id="viewTerm"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">School Year:</div>
                        <div class="col-md-8" id="viewSchoolYear"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">Class Type:</div>
                        <div class="col-md-8" id="viewClassType"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">Assigned Teacher:</div>
                        <div class="col-md-8" id="viewTeacher"></div>
                    </div>
                    
                    <hr>
                    
                    <h5 class="mt-4 mb-3">Students in this Class</h5>
                    <div id="classStudents">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2">Loading students...</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // View Class Modal
        const viewClassModal = document.getElementById('viewClassModal');
        if (viewClassModal) {
            viewClassModal.addEventListener('show.bs.modal', event => {
                const button = event.relatedTarget;
                const classId = button.getAttribute('data-classid');
                
                // Set basic class info
                document.getElementById('viewCourseCode').textContent = button.getAttribute('data-coursecode');
                document.getElementById('viewCourseName').textContent = button.getAttribute('data-coursename');
                document.getElementById('viewSection').textContent = button.getAttribute('data-section');
                document.getElementById('viewYearLevel').textContent = button.getAttribute('data-yearlevel') + ' Year';
                document.getElementById('viewTerm').textContent = button.getAttribute('data-term');
                document.getElementById('viewSchoolYear').textContent = button.getAttribute('data-schoolyear');
                document.getElementById('viewClassType').textContent = button.getAttribute('data-classtype').replace('_', ' ').toUpperCase();
                document.getElementById('viewTeacher').textContent = button.getAttribute('data-teacher');
                
                // Fetch students via AJAX
                fetch(`get_class_students.php?class_id=${classId}`)
                    .then(response => response.text())
                    .then(data => {
                        document.getElementById('classStudents').innerHTML = data;
                    })
                    .catch(error => {
                        document.getElementById('classStudents').innerHTML = `
                            <div class="alert alert-danger">
                                Error loading students: ${error}
                            </div>
                        `;
                    });
            });
        }

        // Edit Class Modal
        const editClassModal = document.getElementById('editClassModal');
        if (editClassModal) {
            editClassModal.addEventListener('show.bs.modal', event => {
                const button = event.relatedTarget;
                
                // Populate form fields with class data
                document.getElementById('edit_class_id').value = button.getAttribute('data-classid');
                document.getElementById('edit_course_code').value = button.getAttribute('data-coursecode');
                document.getElementById('edit_course_name').value = button.getAttribute('data-coursename');
                document.getElementById('edit_section').value = button.getAttribute('data-section');
                document.getElementById('edit_year_level').value = button.getAttribute('data-yearlevel');
                document.getElementById('edit_term_id').value = button.getAttribute('data-termid');
                document.getElementById('edit_school_year_id').value = button.getAttribute('data-schoolyearid');
                document.getElementById('edit_class_type').value = button.getAttribute('data-classtype');
                document.getElementById('edit_assigned_teacher_id').value = button.getAttribute('data-assignedteacherid');
            });
        }

        // Auto-focus on search field if it has value
        document.addEventListener('DOMContentLoaded', function() {
            const searchField = document.querySelector('input[name="search"]');
            if (searchField && searchField.value) {
                searchField.focus();
            }
            
            // Show modal if there was an error submitting
            <?php if ($error && $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                <?php if (isset($_POST['add_class'])): ?>
                    const addClassModal = new bootstrap.Modal(document.getElementById('addClassModal'));
                    addClassModal.show();
                <?php elseif (isset($_POST['update_class'])): ?>
                    const editClassModal = new bootstrap.Modal(document.getElementById('editClassModal'));
                    editClassModal.show();
                <?php endif; ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>