<?php
require_once '../config/init.php';
requireLogin();

require_once '../classes/Account.php';

$user_id = $_SESSION['user_id'];
$account_obj = new Account($conn);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account_type = sanitize($_POST['account_type'] ?? '');
    $initial_balance = floatval($_POST['initial_balance'] ?? 0);
    
    // Validation
    if (empty($account_type)) {
        $error = 'Please select an account type!';
    } elseif (!in_array($account_type, ['checking', 'savings', 'business'])) {
        $error = 'Invalid account type!';
    } elseif ($initial_balance < 0) {
        $error = 'Initial balance cannot be negative!';
    } else {
        $account_obj->user_id = $user_id;
        $account_obj->account_type = $account_type;
        $account_obj->balance = $initial_balance;
        
        // Set interest rate based on account type
        switch ($account_type) {
            case 'savings':
                $account_obj->interest_rate = 1.5;
                break;
            case 'business':
                $account_obj->interest_rate = 0.75;
                break;
            default:
                $account_obj->interest_rate = 0.5;
        }
        
        if ($account_obj->create()) {
            $success = 'Account created successfully! Account Number: ' . $account_obj->account_number;
        } else {
            $error = 'Failed to create account. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .account-type-card {
            border: 2px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .account-type-card:hover {
            border-color: #667eea;
            background-color: #f8f9fa;
        }
        .account-type-card.selected {
            border-color: #667eea;
            background-color: #e8eaf6;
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
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-plus"></i> Open New Account</h5>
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
                            <a href="dashboard.php" class="btn btn-primary w-100">Back to Dashboard</a>
                        <?php else: ?>
                            <form method="POST">
                                <h6 class="mb-3">Select Account Type</h6>
                                
                                <div class="account-type-card" onclick="selectAccountType(this, 'checking')">
                                    <input type="radio" name="account_type" value="checking" id="checking" style="display: none;">
                                    <div>
                                        <i class="fas fa-credit-card" style="font-size: 2em; color: #667eea;"></i>
                                        <h6 class="mt-2 mb-1">Checking Account</h6>
                                        <p class="text-muted mb-0">Perfect for everyday banking with debit card access and check writing capabilities.</p>
                                        <p class="text-muted mt-2"><strong>Interest Rate: 0.5% APY</strong></p>
                                    </div>
                                </div>

                                <div class="account-type-card" onclick="selectAccountType(this, 'savings')">
                                    <input type="radio" name="account_type" value="savings" id="savings" style="display: none;">
                                    <div>
                                        <i class="fas fa-piggy-bank" style="font-size: 2em; color: #28a745;"></i>
                                        <h6 class="mt-2 mb-1">Savings Account</h6>
                                        <p class="text-muted mb-0">Build your savings with competitive interest rates and no monthly fees.</p>
                                        <p class="text-muted mt-2"><strong>Interest Rate: 1.5% APY</strong></p>
                                    </div>
                                </div>

                                <div class="account-type-card" onclick="selectAccountType(this, 'business')">
                                    <input type="radio" name="account_type" value="business" id="business" style="display: none;">
                                    <div>
                                        <i class="fas fa-briefcase" style="font-size: 2em; color: #ffc107;"></i>
                                        <h6 class="mt-2 mb-1">Business Account</h6>
                                        <p class="text-muted mb-0">Designed for businesses with advanced features and dedicated support.</p>
                                        <p class="text-muted mt-2"><strong>Interest Rate: 0.75% APY</strong></p>
                                    </div>
                                </div>

                                <hr>

                                <div class="mb-3">
                                    <label class="form-label">Initial Balance (Optional)</label>
                                    <input type="number" name="initial_balance" step="0.01" min="0" class="form-control" placeholder="Enter initial deposit amount">
                                    <small class="text-muted">You can deposit money later if you prefer</small>
                                </div>

                                <button type="submit" class="btn btn-success w-100">
                                    <i class="fas fa-check"></i> Create Account
                                </button>
                                <a href="dashboard.php" class="btn btn-secondary w-100 mt-2">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectAccountType(element, type) {
            // Remove selected class from all cards
            document.querySelectorAll('.account-type-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            element.classList.add('selected');
            
            // Set radio button value
            document.getElementById(type).checked = true;
        }
    </script>
</body>
</html>