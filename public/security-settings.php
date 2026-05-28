<?php
require_once '../config/init.php';
requireLogin();

require_once '../classes/User.php';

$user_id = $_SESSION['user_id'];
$user_obj = new User($conn);
$user = $user_obj->getById($user_id);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'enable_2fa') {
        // Generate 2FA secret
        $secret = bin2hex(random_bytes(16));
        $query = "UPDATE users SET two_fa_secret = ?, two_fa_enabled = 0 WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $secret, $user_id);
        
        if ($stmt->execute()) {
            $success = "2FA enabled! Save your secret: $secret";
            $user = $user_obj->getById($user_id);
        } else {
            $error = "Failed to enable 2FA";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Settings - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Bank System</a>
            <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="fas fa-shield-alt"></i> Security Settings</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <!-- Two-Factor Authentication -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h6 class="mb-0">Two-Factor Authentication (2FA)</h6>
                            </div>
                            <div class="card-body">
                                <p>Enable 2FA to add an extra layer of security to your account.</p>
                                <?php if (isset($user['two_fa_enabled']) && $user['two_fa_enabled']): ?>
                                    <span class="badge bg-success">2FA Enabled</span>
                                    <form method="POST" class="mt-3">
                                        <input type="hidden" name="action" value="disable_2fa">
                                        <button type="submit" class="btn btn-danger">Disable 2FA</button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-secondary">2FA Disabled</span>
                                    <form method="POST" class="mt-3">
                                        <input type="hidden" name="action" value="enable_2fa">
                                        <button type="submit" class="btn btn-primary">Enable 2FA</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Active Sessions -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Active Sessions</h6>
                            </div>
                            <div class="card-body">
                                <p><strong>Current Session:</strong> Active</p>
                                <p><strong>Last Login:</strong> <?php echo $user['last_login'] ? date('M d, Y H:i A', strtotime($user['last_login'])) : 'Never'; ?></p>
                                <button class="btn btn-warning">Logout All Devices</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>