<?php
session_start();
require_once 'includes/config.php';

// Redirect logged in users to their dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: teacher/dashboard.php');
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome | ISPSC Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-maroon: #7A091F;
            --secondary-maroon: #5a0718;
            --light-gray: #f8f9fa;
            --dark-gray: #343a40;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary-maroon), var(--secondary-maroon));
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
        }
        
        .announcement-container {
            width: 100%;
            max-width: 800px;
            margin: 50px auto;
        }
        
        .announcement-card {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: fadeIn 0.5s ease-in-out;
        }
        
        .announcement-header {
            background-color: var(--primary-maroon);
            padding: 25px 20px;
            text-align: center;
            color: white;
        }
        
        .announcement-body {
            padding: 30px;
        }
        
        .logo-container {
            margin-bottom: 20px;
        }
        
        .logo {
            max-width: 120px;
            height: auto;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
        }
        
        .system-name {
            font-size: 1.8rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin: 15px 0 5px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .system-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        
        .announcement-content {
            margin: 30px 0;
        }
        
        .announcement-title {
            color: var(--primary-maroon);
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .btn-login {
            background-color: var(--primary-maroon);
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-login:hover {
            background-color: var(--secondary-maroon);
            transform: translateY(-2px);
            color: white;
        }
        
        .footer {
            color: rgba(255, 255, 255, 0.7);
            text-align: center;
            padding: 20px 0;
            margin-top: auto;
            font-size: 0.9rem;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 576px) {
            .announcement-card {
                margin: 0 15px;
            }
            
            .system-name {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="announcement-container">
        <div class="announcement-card">
            <div class="announcement-header">
                <div class="logo-container">
                    <!-- ISPSC Logo -->
                    <svg class="logo" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="50" cy="50" r="45" fill="white"/>
                        <text x="50" y="50" font-family="Arial" font-size="30" text-anchor="middle" fill="#7A091F" dy=".3em">ISPSC</text>
                    </svg>
                    <div class="system-name">Attendance System</div>
                    <div class="system-subtitle">Ilocos Sur Polytechnic State College</div>
                </div>
            </div>
            
            <div class="announcement-body">
                <div class="announcement-content">
                    <h2 class="announcement-title">Announcements</h2>
                    
                    <div class="alert alert-info">
                        <h4>Welcome to ISPSC Attendance System</h4>
                        <p>This system is designed to help teachers and administrators manage class attendance efficiently.</p>
                        <p>Please login to access the system features.</p>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h4>System Maintenance</h4>
                        <p>There will be a scheduled maintenance on <strong>December 25, 2023</strong> from 12:00 AM to 6:00 AM. The system will be unavailable during this time.</p>
                    </div>
                    
                    <div class="alert alert-success">
                        <h4>New Features</h4>
                        <p>We've added new reporting capabilities. Now you can generate attendance reports by class, date range, and student.</p>
                    </div>
                </div>
                
                <div class="text-center">
                    <a href="login.php" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Login to the System
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="footer">
        <p>© <?php echo date('Y'); ?> Ilocos Sur Polytechnic State College | Attendance Management System v1.0</p>
        <p>Designed for ISPSC with ❤️ | Secure Attendance Tracking</p>
    </div>
</body>
</html>