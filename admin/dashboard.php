<?php
require_once '../includes/config.php';
require_once '../includes/auth_check.php';

// Verify admin role
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Fetch statistics for the dashboard
$stmt = $pdo->query("SELECT COUNT(*) as total_classes FROM classes");
$total_classes = $stmt->fetch()['total_classes'];

$stmt = $pdo->query("SELECT COUNT(*) as total_teachers FROM users WHERE role = 'teacher'");
$total_teachers = $stmt->fetch()['total_teachers'];

$stmt = $pdo->query("SELECT COUNT(*) as total_students FROM students");
$total_students = $stmt->fetch()['total_students'];

$stmt = $pdo->query("SELECT COUNT(*) as total_attendance FROM attendance");
$total_attendance = $stmt->fetch()['total_attendance'];

// Get recent classes using existing columns
$stmt = $pdo->query("
    SELECT 'class' as type, class_id as id, course_name as title, 
           CONCAT('Created: ', DATE_FORMAT(NOW(), '%M %d, %Y')) as info
    FROM classes 
    ORDER BY class_id DESC 
    LIMIT 5
");
$recent_classes = $stmt->fetchAll();

// Get recent students using existing columns
$stmt = $pdo->query("
    SELECT 'student' as type, student_id as id, 
           CONCAT(first_name, ' ', last_name) as title,
           CONCAT('Added: ', DATE_FORMAT(NOW(), '%M %d, %Y')) as info
    FROM students 
    ORDER BY student_id DESC 
    LIMIT 5
");
$recent_students = $stmt->fetchAll();

$recent_activity = array_merge($recent_classes, $recent_students);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | ISPSC Attendance</title>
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
            .stats-container {
                grid-template-columns: 1fr;
            }
            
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
            <a href="dashboard.php" class="sidebar-item active">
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
            <h1 class="page-title">Admin Dashboard</h1>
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
        
        <!-- Stats Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon" style="background-color: rgba(122, 9, 31, 0.1); color: var(--primary);">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number"><?php echo $total_classes; ?></h3>
                    <p class="stat-title">Total Classes</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: rgba(106, 176, 76, 0.1); color: #6ab04c;">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number"><?php echo $total_teachers; ?></h3>
                    <p class="stat-title">Teachers</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: rgba(52, 152, 219, 0.1); color: #3498db;">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number"><?php echo $total_students; ?></h3>
                    <p class="stat-title">Students</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: rgba(155, 89, 182, 0.1); color: #9b59b6;">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number"><?php echo $total_attendance; ?></h3>
                    <p class="stat-title">Attendance Records</p>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-8">
                <!-- Quick Actions -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h3 class="section-title">Quick Actions</h3>
                    </div>
                    <div class="quick-actions">
                        <a href="manage_classes.php" class="action-card">
                            <div class="action-icon">
                                <i class="fas fa-plus-circle"></i>
                            </div>
                            <p class="action-title">Add New Class</p>
                        </a>
                        
                        <a href="manage_users.php" class="action-card">
                            <div class="action-icon">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <p class="action-title">Add New User</p>
                        </a>
                        
                        <a href="manage_students.php" class="action-card">
                            <div class="action-icon">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <p class="action-title">Manage Students</p>
                        </a>
                        
                        <a href="reports.php" class="action-card">
                            <div class="action-icon">
                                <i class="fas fa-file-export"></i>
                            </div>
                            <p class="action-title">Generate Reports</p>
                        </a>
                    </div>
                </div>
                
                <!-- Recent Activity -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h3 class="section-title">Recent Activity</h3>
                        <a href="#" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    
                    <ul class="activity-list">
                        <?php foreach($recent_activity as $activity): ?>
                        <li class="activity-item">
                            <div class="activity-icon">
                                <?php if($activity['type'] == 'class'): ?>
                                <i class="fas fa-book"></i>
                                <?php else: ?>
                                <i class="fas fa-user-graduate"></i>
                                <?php endif; ?>
                            </div>
                            <div class="activity-content">
                                <h4 class="activity-title">
                                    <?php if($activity['type'] == 'class'): ?>
                                    New Class Created: <?php echo htmlspecialchars($activity['title']); ?>
                                    <?php else: ?>
                                    New Student Added: <?php echo htmlspecialchars($activity['title']); ?>
                                    <?php endif; ?>
                                </h4>
                                <p class="activity-meta">
                                    <?php echo htmlspecialchars($activity['info']); ?>
                                </p>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            
            <div class="col-lg-4">
                <!-- System Status -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h3 class="section-title">System Status</h3>
                    </div>
                    
                    <div class="list-group">
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <span>Database</span>
                                <span class="badge bg-success">Online</span>
                            </div>
                        </div>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <span>Storage</span>
                                <span class="badge bg-success">Normal</span>
                            </div>
                        </div>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <span>Security</span>
                                <span class="badge bg-success">Active</span>
                            </div>
                        </div>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <span>Last Backup</span>
                                <span class="text-muted">Yesterday, 2:30 AM</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Announcements -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h3 class="section-title">Announcements</h3>
                    </div>
                    
                    <div class="alert alert-primary">
                        <h5>System Maintenance</h5>
                        <p class="small">Scheduled maintenance this Sunday from 2:00 AM to 4:00 AM. The system will be unavailable during this time.</p>
                        <p class="text-muted small mb-0">Posted: Aug 10, 2023</p>
                    </div>
                    
                    <div class="alert alert-info">
                        <h5>New Features</h5>
                        <p class="small">The attendance export feature has been enhanced. You can now export attendance reports in CSV format.</p>
                        <p class="text-muted small mb-0">Posted: Aug 5, 2023</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simple animations for page elements
        document.addEventListener('DOMContentLoaded', function() {
            // Animate stat cards on scroll
            const statCards = document.querySelectorAll('.stat-card');
            
            statCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = 0;
                    card.style.transform = 'translateY(20px)';
                    card.style.transition = 'opacity 0.5s, transform 0.5s';
                    
                    setTimeout(() => {
                        card.style.opacity = 1;
                        card.style.transform = 'translateY(0)';
                    }, 100);
                }, index * 100);
            });
        });
    </script>
</body>
</html>