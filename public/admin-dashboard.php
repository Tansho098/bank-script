<?php
require_once '../config/init.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    redirect(SITE_URL . 'login.php');
}

require_once '../classes/User.php';
require_once '../classes/Account.php';
require_once '../classes/Transaction.php';

$conn_query = "SELECT COUNT(*) as total FROM users";
$result = $conn->query($conn_query);
$total_users = $result->fetch_assoc()['total'];

$conn_query = "SELECT COUNT(*) as total FROM accounts";
$result = $conn->query($conn_query);
$total_accounts = $result->fetch_assoc()['total'];

$conn_query = "SELECT SUM(balance) as total_balance FROM accounts";
$result = $conn->query($conn_query);
$total_balance = $result->fetch_assoc()['total_balance'] ?? 0;

$conn_query = "SELECT COUNT(*) as total FROM transactions WHERE DATE(created_at) = CURDATE()";
$result = $conn->query($conn_query);
$today_transactions = $result->fetch_assoc()['total'];

$conn_query = "SELECT SUM(amount) as total FROM transactions WHERE DATE(created_at) = CURDATE() AND transaction_type IN ('deposit', 'transfer') AND to_account_id IS NOT NULL";
$result = $conn->query($conn_query);
$today_deposits = $result->fetch_assoc()['total_amount'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.0/chart.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar {
            background: #2c3e50;
            min-height: 100vh;
            padding: 20px 0;
        }
        .sidebar a {
            color: #ecf0f1;
            padding: 15px 20px;
            display: block;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        .sidebar a:hover,
        .sidebar a.active {
            background-color: #34495e;
            border-left-color: #667eea;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }
        .stat-value {
            font-size: 2em;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            color: #999;
            font-size: 0.9em;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">
                <i class="fas fa-lock"></i> Admin Dashboard
            </span>
            <div>
                <span class="text-light me-3">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="../logout.php" class="btn btn-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 sidebar">
                <h6 class="px-3 py-2 text-uppercase text-muted">Menu</h6>
                <a href="admin-dashboard.php" class="active">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="admin-users.php">
                    <i class="fas fa-users"></i> Manage Users
                </a>
                <a href="admin-accounts.php">
                    <i class="fas fa-credit-card"></i> Manage Accounts
                </a>
                <a href="admin-transactions.php">
                    <i class="fas fa-exchange-alt"></i> Transactions
                </a>
                <a href="admin-loans.php">
                    <i class="fas fa-money-bill-wave"></i> Loans
                </a>
                <a href="admin-reports.php">
                    <i class="fas fa-chart-bar"></i> Reports
                </a>
                <a href="admin-logs.php">
                    <i class="fas fa-file-alt"></i> Audit Logs
                </a>
                <a href="admin-support.php">
                    <i class="fas fa-headset"></i> Support Tickets
                </a>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 p-4">
                <h2 class="mb-4">Dashboard Overview</h2>

                <!-- Stats Row -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <i class="fas fa-users" style="font-size: 2em; color: #667eea;"></i>
                            <div class="stat-value"><?php echo $total_users; ?></div>
                            <div class="stat-label">Total Users</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <i class="fas fa-credit-card" style="font-size: 2em; color: #28a745;"></i>
                            <div class="stat-value"><?php echo $total_accounts; ?></div>
                            <div class="stat-label">Active Accounts</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <i class="fas fa-money-bill" style="font-size: 2em; color: #ffc107;"></i>
                            <div class="stat-value">$<?php echo number_format($total_balance, 0); ?></div>
                            <div class="stat-label">Total Balance</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <i class="fas fa-exchange-alt" style="font-size: 2em; color: #dc3545;"></i>
                            <div class="stat-value"><?php echo $today_transactions; ?></div>
                            <div class="stat-label">Today's Transactions</div>
                        </div>
                    </div>
                </div>

                <!-- Additional Info -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">System Status</h5>
                            </div>
                            <div class="card-body">
                                <p><strong>Database:</strong> <span class="badge bg-success">Connected</span></p>
                                <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
                                <p><strong>Memory Usage:</strong> <?php echo round(memory_get_usage() / 1024 / 1024, 2); ?> MB</p>
                                <p class="mb-0"><strong>Server Time:</strong> <?php echo date('M d, Y H:i:s A'); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <a href="admin-users.php" class="btn btn-sm btn-primary mb-2 w-100">
                                    <i class="fas fa-user-plus"></i> Add User
                                </a>
                                <a href="admin-transactions.php" class="btn btn-sm btn-success mb-2 w-100">
                                    <i class="fas fa-eye"></i> View Transactions
                                </a>
                                <a href="admin-reports.php" class="btn btn-sm btn-warning mb-2 w-100">
                                    <i class="fas fa-download"></i> Generate Report
                                </a>
                                <a href="admin-logs.php" class="btn btn-sm btn-danger w-100">
                                    <i class="fas fa-shield-alt"></i> View Audit Logs
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.0/chart.min.js"></script>
</body>
</html>