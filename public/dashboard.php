<?php
require_once '../config/init.php';
requireLogin();

require_once '../classes/Account.php';

$user_id = $_SESSION['user_id'];
$account = new Account($conn);
$accounts = $account->getByUserId($user_id);

$total_balance = 0;
foreach ($accounts as $acc) {
    $total_balance += $acc['balance'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .balance-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
        }
        .balance-amount {
            font-size: 2.5em;
            font-weight: bold;
            margin-top: 10px;
        }
        .account-item {
            border-left: 4px solid #667eea;
            padding: 15px;
            margin-bottom: 10px;
            background: white;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-university"></i> Bank System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                            <li><a class="dropdown-item" href="change-password.php">Change Password</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12">
                <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
            </div>
        </div>

        <!-- Total Balance -->
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="balance-card">
                    <h5>Total Balance</h5>
                    <div class="balance-amount">$<?php echo number_format($total_balance, 2); ?></div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-md-12">
                <h4>Quick Actions</h4>
                <div class="btn-group mb-3" role="group">
                    <a href="deposit.php" class="btn btn-primary"><i class="fas fa-plus"></i> Deposit</a>
                    <a href="withdrawal.php" class="btn btn-warning"><i class="fas fa-minus"></i> Withdrawal</a>
                    <a href="transfer.php" class="btn btn-info"><i class="fas fa-exchange-alt"></i> Transfer</a>
                    <a href="loans.php" class="btn btn-danger"><i class="fas fa-money-bill-wave"></i> Loans</a>
                </div>
            </div>
        </div>

        <!-- Accounts -->
        <div class="row mt-4">
            <div class="col-md-12">
                <h4>Your Accounts</h4>
                <?php if (count($accounts) > 0): ?>
                    <?php foreach ($accounts as $acc): ?>
                        <div class="account-item">
                            <div class="row">
                                <div class="col-md-8">
                                    <h6><?php echo ucfirst($acc['account_type']); ?> Account</h6>
                                    <p class="text-muted mb-0">Account #: <?php echo htmlspecialchars($acc['account_number']); ?></p>
                                </div>
                                <div class="col-md-4 text-end">
                                    <h5>$<?php echo number_format($acc['balance'], 2); ?></h5>
                                    <a href="account-details.php?id=<?php echo $acc['id']; ?>" class="btn btn-sm btn-outline-primary">Details</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">No accounts found. Please contact support.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Create New Account -->
        <div class="row mt-4">
            <div class="col-md-12">
                <a href="create-account.php" class="btn btn-success"><i class="fas fa-plus"></i> Open New Account</a>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>