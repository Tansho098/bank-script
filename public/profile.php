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
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $state = sanitize($_POST['state'] ?? '');
    $zip_code = sanitize($_POST['zip_code'] ?? '');
    
    if (empty($first_name) || empty($last_name)) {
        $error = 'First and last names are required!';
    } else {
        $user_obj->id = $user_id;
        $user_obj->first_name = $first_name;
        $user_obj->last_name = $last_name;
        $user_obj->phone = $phone;
        $user_obj->address = $address;
        $user_obj->city = $city;
        $user_obj->state = $state;
        $user_obj->zip_code = $zip_code;
        
        if ($user_obj->updateProfile()) {
            $success = 'Profile updated successfully!';
            $_SESSION['user_name'] = $first_name . ' ' . $last_name;
            $user = $user_obj->getById($user_id);
        } else {
            $error = 'Failed to update profile. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .info-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-university"></i> Bank System
            </a>
            <div class="ms-auto">
                <a href="dashboard.php" class="btn btn-light btn-sm">Dashboard</a>
                <a href="logout.php" class="btn btn-light btn-sm ms-2">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-3">
                <!-- Profile Sidebar -->
                <div class="profile-header text-center">
                    <i class="fas fa-user-circle" style="font-size: 80px; margin-bottom: 15px;"></i>
                    <h3><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                    <p class="mb-0"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>

                <!-- Profile Menu -->
                <div class="list-group">
                    <a href="profile.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-user"></i> Profile Information
                    </a>
                    <a href="change-password.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-key"></i> Change Password
                    </a>
                    <a href="account-details.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-credit-card"></i> Accounts
                    </a>
                </div>
            </div>

            <div class="col-md-9">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-user"></i> Edit Profile</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">First Name *</label>
                                    <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Last Name *</label>
                                    <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                <small class="text-muted">Email cannot be changed</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user['address']); ?>">
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($user['city']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">State</label>
                                    <input type="text" name="state" class="form-control" value="<?php echo htmlspecialchars($user['state']); ?>">
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Zip Code</label>
                                    <input type="text" name="zip_code" class="form-control" value="<?php echo htmlspecialchars($user['zip_code']); ?>">
                                </div>
                            </div>

                            <div class="info-box">
                                <strong>Account Status:</strong> <span class="badge bg-success"><?php echo ucfirst($user['account_status']); ?></span><br>
                                <strong>Member Since:</strong> <?php echo date('M d, Y', strtotime($user['created_at'])); ?><br>
                                <strong>Last Login:</strong> <?php echo $user['last_login'] ? date('M d, Y H:i A', strtotime($user['last_login'])) : 'Never'; ?>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>