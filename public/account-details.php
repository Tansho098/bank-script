<?php
require_once '../config/init.php';
requireLogin();

require_once '../classes/Account.php';
require_once '../classes/Transaction.php';

$user_id = $_SESSION['user_id'];
$account_id = intval($_GET['id'] ?? 0);

if ($account_id === 0) {
    redirect(SITE_URL . 'dashboard.php');
}

$account_obj = new Account($conn);
$account = $account_obj->getById($account_id);

// Verify account belongs to user
if (!$account || $account['user_id'] != $user_id) {
    redirect(SITE_URL . 'dashboard.php');
}

$transaction_obj = new Transaction($conn);
$transactions = $transaction_obj->getByAccountId($account_id, 50);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Details - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .account-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .balance-display {
            font-size: 2.5em;
            font-weight: bold;
        }
        .transaction-in {
            color: #28a745;
        }
        .transaction-out {
            color: #dc3545;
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
        <!-- Account Header -->
        <div class="account-header">
            <div class="row">
                <div class="col-md-8">
                    <h2><?php echo ucfirst($account['account_type']); ?> Account</h2>
                    <p class="mb-2">Account Number: <strong><?php echo htmlspecialchars($account['account_number']); ?></strong></p>
                    <p class="mb-0">Status: <span class="badge bg-success"><?php echo ucfirst($account['account_status']); ?></span></p>
                </div>
                <div class="col-md-4 text-end">
                    <p class="mb-0">Current Balance</p>
                    <div class="balance-display">$<?php echo number_format($account['balance'], 2); ?></div>
                </div>
            </div>
        </div>

        <!-- Account Information -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <h6 class="text-muted">Interest Rate</h6>
                        <h4><?php echo $account['interest_rate']; ?>%</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <h6 class="text-muted">Created Date</h6>
                        <h4><?php echo date('M d, Y', strtotime($account['created_at'])); ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <h6 class="text-muted">Total Transactions</h6>
                        <h4><?php echo count($transactions); ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <h6 class="text-muted">Last Updated</h6>
                        <h4><?php echo date('M d, Y', strtotime($account['updated_at'])); ?></h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="btn-group" role="group">
                    <a href="deposit.php" class="btn btn-primary"><i class="fas fa-plus"></i> Deposit</a>
                    <a href="withdrawal.php" class="btn btn-warning"><i class="fas fa-minus"></i> Withdrawal</a>
                    <a href="transfer.php" class="btn btn-info"><i class="fas fa-exchange-alt"></i> Transfer</a>
                </div>
            </div>
        </div>

        <!-- Transaction History -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-history"></i> Transaction History</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($transactions) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Description</th>
                                            <th>Amount</th>
                                            <th>Reference #</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($transactions as $txn): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y H:i A', strtotime($txn['created_at'])); ?></td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo ucfirst($txn['transaction_type']); ?></span>
                                                </td>
                                                <td><?php echo htmlspecialchars($txn['description']); ?></td>
                                                <td>
                                                    <span class="<?php echo in_array($txn['transaction_type'], ['deposit', 'transfer']) && $txn['to_account_id'] == $account_id ? 'transaction-in' : 'transaction-out'; ?>">
                                                        <?php 
                                                        if ($txn['transaction_type'] === 'deposit' || ($txn['transaction_type'] === 'transfer' && $txn['to_account_id'] == $account_id)) {
                                                            echo '+$' . number_format($txn['amount'], 2);
                                                        } else {
                                                            echo '-$' . number_format($txn['amount'], 2);
                                                        }
                                                        ?>
                                                    </span>
                                                </td>
                                                <td><code><?php echo htmlspecialchars($txn['reference_number']); ?></code></td>
                                                <td>
                                                    <?php 
                                                    $status_color = $txn['status'] === 'completed' ? 'success' : ($txn['status'] === 'pending' ? 'warning' : 'danger');
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_color; ?>"><?php echo ucfirst($txn['status']); ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle"></i> No transactions yet.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>