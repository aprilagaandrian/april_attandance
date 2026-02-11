<?php
session_start();

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logged Out | ISPSC Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-maroon: #7A091F;
            --secondary-maroon: #5a0718;
            --light-gray: #f8f9fa;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary-maroon), var(--secondary-maroon));
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .logout-container {
            width: 100%;
            max-width: 500px;
        }
        
        .logout-card {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: fadeIn 0.6s ease-out;
        }
        
        .logout-header {
            background-color: var(--primary-maroon);
            padding: 30px 20px;
            text-align: center;
            color: white;
        }
        
        .logout-body {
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
        
        .logout-message {
            text-align: center;
            margin: 30px 0;
        }
        
        .logout-icon {
            font-size: 5rem;
            color: var(--primary-maroon);
            margin-bottom: 20px;
            animation: bounce 1s infinite alternate;
        }
        
        .logout-text {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary-maroon);
            margin-bottom: 20px;
        }
        
        .logout-subtext {
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 30px;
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
            font-size: 1.1rem;
        }
        
        .btn-login:hover {
            background-color: var(--secondary-maroon);
            transform: translateY(-3px);
            color: white;
            box-shadow: 0 5px 15px rgba(122, 9, 31, 0.3);
        }
        
        .footer {
            color: rgba(255, 255, 255, 0.7);
            text-align: center;
            padding: 20px 0;
            margin-top: 20px;
            font-size: 0.9rem;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes bounce {
            from { transform: translateY(0); }
            to { transform: translateY(-15px); }
        }
        
        @media (max-width: 576px) {
            .logout-card {
                margin: 0 15px;
            }
            
            .system-name {
                font-size: 1.5rem;
            }
            
            .logout-text {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
    <div class="logout-container">
        <div class="logout-card">
            <div class="logout-header">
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
            
            <div class="logout-body">
                <div class="logout-message">
                    <div class="logout-icon">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                    <h2 class="logout-text">You have been logged out</h2>
                    <p class="logout-subtext">Your session has been securely terminated.</p>
                    
                    <a href="login.php" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Return to Login
                    </a>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p>© <?php echo date('Y'); ?> Ilocos Sur Polytechnic State College | Attendance Management System v1.0</p>
            <p>Designed for ISPSC with ❤️ | Secure Attendance Tracking</p>
        </div>
    </div>

    <script>
        // Auto-redirect after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                window.location.href = 'login.php';
            }, 5000);
        });
    </script>
</body>
</html>