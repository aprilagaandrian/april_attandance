<?php
require_once '../includes/config.php';
require_once '../includes/auth_check.php';

// Verify teacher role
if ($_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

// Fetch teacher's classes
$teacher_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM classes WHERE assigned_teacher_id = ?");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard | ISPSC Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        
        .sidebar-brand img {
            height: 60px;
            margin-bottom: 10px;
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
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background-color: var(--primary);
            color: white;
            font-weight: 600;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .badge-lecture {
            background-color: #6f42c1;
        }
        
        .badge-lab {
            background-color: #20c997;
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
            <a href="dashboard.php" class="sidebar-item active">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="attendance.php" class="sidebar-item">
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
            <h1 class="page-title">Teacher Dashboard</h1>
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
        
        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>My Classes</span>
                        <span class="badge bg-light text-dark"><?= count($classes) ?> classes</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($classes)): ?>
                            <div class="alert alert-info mb-0">No classes assigned</div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($classes as $class): ?>
                                <a href="attendance.php?class_id=<?= $class['class_id'] ?>" 
                                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1"><?= htmlspecialchars($class['course_code']) ?> - <?= htmlspecialchars($class['course_name']) ?></h6>
                                        <small class="text-muted">
                                            Section <?= htmlspecialchars($class['section']) ?> | 
                                            Year <?= $class['year_level'] ?>
                                        </small>
                                    </div>
                                    <span class="badge <?= $class['class_type'] === 'lecture' ? 'badge-lecture' : 'badge-lab' ?>">
                                        <?= ucfirst(str_replace('_', ' ', $class['class_type'])) ?>
                                    </span>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">Quick Actions</div>
                    <div class="card-body">
                        <a href="attendance.php" class="btn btn-primary w-100 mb-3">
                            <i class="fas fa-clipboard-check me-2"></i> Take Attendance
                        </a>
                        <a href="reports.php" class="btn btn-outline-primary w-100 mb-3">
                            <i class="fas fa-chart-pie me-2"></i> View Reports
                        </a>
                        <a href="settings.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-cog me-2"></i> Account Settings
                        </a>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">Recent Activity</div>
                    <div class="card-body">
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle me-2"></i> 
                            You haven't taken any attendance yet
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>