<?php
require_once '../includes/config.php';
require_once '../includes/auth_check.php';

// Verify admin role
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_reset'])) {
    try {
        $pdo->beginTransaction();
        
        // Disable foreign key checks
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        
        // Clear transactional tables
        $tables = ['attendance', 'students', 'classes'];
        foreach ($tables as $table) {
            $pdo->exec("TRUNCATE TABLE `$table`");
        }
        
        // Preserve admin and teacher accounts
        $preservedUsers = [1, 2]; // User IDs to preserve
        $placeholders = implode(',', array_fill(0, count($preservedUsers), '?'));
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id NOT IN ($placeholders)");
        $stmt->execute($preservedUsers);
        
        // Reset auto-increment counters
        $pdo->exec("ALTER TABLE attendance AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE students AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE classes AUTO_INCREMENT = 1");
        
        // Re-enable foreign key checks
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        
        $pdo->commit();
        $success = true;
        $message = "Database reset successfully! All attendance, student, and class data has been cleared.";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $message = "Error resetting database: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Database</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .danger-zone {
            border: 2px solid #dc3545;
            border-radius: 10px;
            padding: 20px;
            background-color: #fff5f5;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-5">
        <h1 class="mb-4">Database Reset</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?= $success ? 'success' : 'danger' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="danger-zone">
            <h2 class="text-danger"><i class="fas fa-exclamation-triangle"></i> Danger Zone</h2>
            <p class="text-muted">This action will permanently delete:</p>
            <ul>
                <li>All attendance records</li>
                <li>All student data</li>
                <li>All class information</li>
                <li>Non-admin user accounts</li>
            </ul>
            <p><strong>Preserved data:</strong> Admin accounts, terms, and school years</p>
            
            <form method="POST" onsubmit="return confirm('This will PERMANENTLY delete all data. Continue?')">
                <div class="mt-4">
                    <label class="form-check-label">
                        <input type="checkbox" class="form-check-input" required>
                        I understand this action is irreversible
                    </label>
                </div>
                <button type="submit" name="confirm_reset" class="btn btn-danger mt-3">
                    <i class="fas fa-database"></i> Reset Database
                </button>
            </form>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>