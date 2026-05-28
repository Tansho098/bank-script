<?php
require_once '../config/init.php';
requireLogin();

require_once '../classes/Account.php';
require_once '../classes/Transaction.php';

$user_id = $_SESSION['user_id'];
$account_obj = new Account($conn);
$accounts = $account_obj->getByUserId($user_id);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account_id = intval($_POST['account_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    
    // Validation
    if ($account_id === 0) {
        $error = 'Please select an account!';
    } elseif ($amount <= 0) {
        $error = 'Amount must be greater than 0!';
    } else {
        // Verify account belongs to user
        $account = $account_obj->getById($account_id);
        if (!$account || $account['user_id'] != $user_id) {
            $error = 'Invalid account!';
        } elseif (!$account_obj->hasSufficientBalance($account_id, $amount)) {
            $error = 'Insufficient balance!';
        } else {
            // Process withdrawal
            $transaction = new Transaction($conn);
            
            // Update account balance
            $account_obj->updateBalance($account_id, -$amount);
            
            // Create transaction record
            if ($transaction->withdrawal($account_id, $amount, $description)) {
                $success = 'Withdrawal successful! Amount: $' . number_format($amount, 2);
            } else {
                $error = 'Withdrawal failed! Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdrawal - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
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
            <div class="col-md-6 offset-md-3">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title mb-4">Make a Withdrawal</h4>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                            <a href="dashboard.php" class="btn btn-primary w-100">Back to Dashboard</a>
                        <?php else: ?>
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Select Account *</label>
                                    <select name="account_id" class="form-control" required>
                                        <option value="">Choose an account</option>
                                        <?php foreach ($accounts as $acc): ?>
                                            <option value="<?php echo $acc['id']; ?>">
                                                <?php echo ucfirst($acc['account_type']); ?> - 
                                                <?php echo $acc['account_number']; ?> - 
                                                Balance: $<?php echo number_format($acc['balance'], 2); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Amount *</label>
                                    <input type="number" name="amount" step="0.01" min="0" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <input type="text" name="description" class="form-control" placeholder="Optional description">
                                </div>
                                
                                <button type="submit" class="btn btn-warning w-100 mb-2">Withdraw</button>
                                <a href="dashboard.php" class="btn btn-secondary w-100">Cancel</a>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>