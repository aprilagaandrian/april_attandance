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

// Add new student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $class_id = (int)$_POST['class_id'];
    $student_number = trim($_POST['student_number']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $middle_name = trim($_POST['middle_name'] ?? '');
    $gender = $_POST['gender'] ?? null;
    $contact = trim($_POST['contact'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Validation
    if (empty($student_number)) {
        $error = "Student number is required";
    } elseif (empty($first_name)) {
        $error = "First name is required";
    } elseif (empty($last_name)) {
        $error = "Last name is required";
    } else {
        try {
            // Check if student number already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_number = ?");
            $stmt->execute([$student_number]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Student number already exists";
            } else {
                $stmt = $pdo->prepare("INSERT INTO students (class_id, student_number, first_name, last_name, middle_name, gender, contact, address) 
                                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$class_id, $student_number, $first_name, $last_name, $middle_name, $gender, $contact, $address]);
                
                if ($stmt->rowCount() > 0) {
                    $success = "Student added successfully";
                } else {
                    $error = "Failed to add student";
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Handle CSV upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_csv'])) {
    // Validate file upload
    if (empty($_FILES['csv_file']['name'])) {
        $error = "Please select a CSV file to upload";
    } elseif ($_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $error = "File upload error: " . $_FILES['csv_file']['error'];
    } else {
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, 'r');
        
        // Skip header row
        fgetcsv($handle);
        
        $successCount = 0;
        $errorCount = 0;
        $errors = [];
        $line = 1; // Start at line 1 (after header)
        
        while (($data = fgetcsv($handle)) !== false) {
            $line++;
            
            // Validate minimum required fields
            if (count($data) < 3 || empty($data[0]) || empty($data[1]) || empty($data[2])) {
                $errorCount++;
                $errors[] = "Row $line: Missing required fields";
                continue;
            }
            
            // Map CSV columns to student fields
            $student = [
                'first_name' => trim($data[0]),
                'last_name' => trim($data[1]),
                'class_id' => (int)trim($data[2]),
                'student_number' => isset($data[3]) ? trim($data[3]) : '',
                'middle_name' => isset($data[4]) ? trim($data[4]) : '',
                'gender' => isset($data[5]) ? trim($data[5]) : null,
                'contact' => isset($data[6]) ? trim($data[6]) : '',
                'address' => isset($data[7]) ? trim($data[7]) : ''
            ];
            
            // Validate class exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM classes WHERE class_id = ?");
            $stmt->execute([$student['class_id']]);
            if ($stmt->fetchColumn() === 0) {
                $errorCount++;
                $errors[] = "Row $line: Invalid class ID";
                continue;
            }
            
            try {
                // Check if student number exists
                if (!empty($student['student_number'])) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_number = ?");
                    $stmt->execute([$student['student_number']]);
                    if ($stmt->fetchColumn() > 0) {
                        $errorCount++;
                        $errors[] = "Row $line: Student number already exists";
                        continue;
                    }
                }
                
                $stmt = $pdo->prepare("INSERT INTO students 
                    (class_id, student_number, first_name, last_name, middle_name, gender, contact, address) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                $stmt->execute([
                    $student['class_id'],
                    $student['student_number'],
                    $student['first_name'],
                    $student['last_name'],
                    $student['middle_name'],
                    $student['gender'],
                    $student['contact'],
                    $student['address']
                ]);
                
                $successCount++;
            } catch (PDOException $e) {
                $errorCount++;
                $errors[] = "Row $line: " . $e->getMessage();
            }
        }
        fclose($handle);
        
        if ($successCount > 0) {
            $success = "Successfully imported $successCount students";
        }
        if ($errorCount > 0) {
            $error = "Failed to import $errorCount students. " . implode('<br>', $errors);
        }
    }
}

// Delete student
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $student_id = (int)$_GET['id'];
    
    try {
        // Check if student has attendance records
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $attendance_count = $stmt->fetchColumn();
        
        if ($attendance_count > 0) {
            $error = "Cannot delete student with attendance records";
        } else {
            $stmt = $pdo->prepare("DELETE FROM students WHERE student_id = ?");
            $stmt->execute([$student_id]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Student deleted successfully";
            } else {
                $error = "Failed to delete student";
            }
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Fetch students with related data
$query = "SELECT s.*, c.course_code, c.course_name, c.section 
          FROM students s
          JOIN classes c ON s.class_id = c.class_id";

// Apply search filter if present
$search = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = trim($_GET['search']);
    $query .= " WHERE s.student_number LIKE :search 
                OR s.first_name LIKE :search 
                OR s.last_name LIKE :search 
                OR CONCAT(s.first_name, ' ', s.last_name) LIKE :search
                OR c.course_code LIKE :search
                OR c.course_name LIKE :search
                OR c.section LIKE :search";
}

$query .= " ORDER BY s.last_name, s.first_name ASC";

// Prepare and execute query
$stmt = $pdo->prepare($query);
if (!empty($search)) {
    $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
}
$stmt->execute();
$students = $stmt->fetchAll();

// Fetch classes for dropdown
$classes = $pdo->query("SELECT class_id, course_code, course_name, section FROM classes ORDER BY course_code")->fetchAll();

// Generate sample CSV if requested
if (isset($_GET['sample'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sample_students.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, [
        'First Name', 
        'Last Name', 
        'Class ID', 
        'Student Number', 
        'Middle Name', 
        'Gender', 
        'Contact', 
        'Address'
    ]);
    
    // Sample data
    fputcsv($output, ['Juan', 'Dela Cruz', '1', '2023-0001', 'M', 'Male', '09123456789', 'Manila']);
    fputcsv($output, ['Maria', 'Santos', '2', '2023-0002', 'C', 'Female', '09987654321', 'Quezon City']);
    
    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students | ISPSC Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            
            .table-header {
                flex-direction: column;
                gap: 15px;
            }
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
            <a href="manage_students.php" class="sidebar-item active">
                <i class="fas fa-user-graduate"></i> <span>Manage Students</span>
            </a>
            <a href="reports.php" class="sidebar-item">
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
            <h1 class="page-title">Manage Students</h1>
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
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                        <i class="fas fa-plus me-2"></i> Add New Student
                    </button>
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#uploadCsvModal">
                        <i class="fas fa-file-import me-2"></i> Import CSV
                    </button>
                </div>
                
                <form method="GET" class="search-form">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Search students..." 
                               value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                        <button class="btn btn-outline-secondary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                        <?php if (!empty($search)): ?>
                        <a href="manage_students.php" class="btn btn-outline-danger">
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
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Gender</th>
                            <th>Contact</th>
                            <th>Class</th>
                            <th>Section</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">No students found</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['student_number']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($student['last_name']); ?>, 
                                    <?php echo htmlspecialchars($student['first_name']); ?>
                                    <?php if (!empty($student['middle_name'])): ?>
                                        <?php echo htmlspecialchars(substr($student['middle_name'], 0, 1) . '.'); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($student['gender'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($student['contact'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($student['course_code']); ?></td>
                                <td><?php echo htmlspecialchars($student['section']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit_student.php?id=<?php echo $student['student_id']; ?>" 
                                           class="btn btn-sm btn-icon btn-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="manage_students.php?action=delete&id=<?php echo $student['student_id']; ?>" 
                                           class="btn btn-sm btn-icon btn-delete" 
                                           title="Delete"
                                           onclick="return confirm('Are you sure you want to delete this student?');">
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

    <!-- Add Student Modal -->
    <div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addStudentModalLabel">Add New Student</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="manage_students.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="student_number" class="form-label required">Student Number</label>
                            <input type="text" class="form-control" id="student_number" name="student_number" required>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="first_name" class="form-label required">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="last_name" class="form-label required">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="middle_name" class="form-label">Middle Name</label>
                            <input type="text" class="form-control" id="middle_name" name="middle_name">
                        </div>
                        <div class="mb-3">
                            <label for="gender" class="form-label">Gender</label>
                            <select class="form-select" id="gender" name="gender">
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="contact" class="form-label">Contact</label>
                            <input type="text" class="form-control" id="contact" name="contact">
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="class_id" class="form-label required">Class</label>
                            <select class="form-select" id="class_id" name="class_id" required>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['class_id']; ?>">
                                    <?php echo htmlspecialchars($class['course_code'] . ' - ' . $class['course_name'] . ' (' . $class['section'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_student" class="btn btn-primary">Add Student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- CSV Upload Modal -->
    <div class="modal fade" id="uploadCsvModal" tabindex="-1" aria-labelledby="uploadCsvModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="uploadCsvModalLabel">Import Students from CSV</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <h6>CSV Format Requirements:</h6>
                            <ul class="mb-0">
                                <li>Required fields: First Name, Last Name, Class ID</li>
                                <li>Optional fields: Student Number, Middle Name, Gender, Contact, Address</li>
                                <li>Download <a href="manage_students.php?sample=1" download>sample CSV template</a></li>
                            </ul>
                        </div>
                        
                        <div class="mb-3">
                            <label for="csv_file" class="form-label">Select CSV File</label>
                            <input class="form-control" type="file" id="csv_file" name="csv_file" accept=".csv" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">CSV Column Order:</label>
                            <ol>
                                <li>First Name (required)</li>
                                <li>Last Name (required)</li>
                                <li>Class ID (required)</li>
                                <li>Student Number (optional)</li>
                                <li>Middle Name (optional)</li>
                                <li>Gender (optional)</li>
                                <li>Contact (optional)</li>
                                <li>Address (optional)</li>
                            </ol>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="upload_csv" class="btn btn-primary">Import Students</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-focus on search field if it has value
            const searchField = document.querySelector('input[name="search"]');
            if (searchField && searchField.value) {
                searchField.focus();
            }
            
            // Show modal if there was an error submitting
            <?php if ($error && $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                <?php if (isset($_POST['upload_csv'])): ?>
                    const uploadCsvModal = new bootstrap.Modal(document.getElementById('uploadCsvModal'));
                    uploadCsvModal.show();
                <?php else: ?>
                    const addStudentModal = new bootstrap.Modal(document.getElementById('addStudentModal'));
                    addStudentModal.show();
                <?php endif; ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>