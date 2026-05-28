<?php
require_once '../config/init.php';
requireLogin();

require_once '../classes/Account.php';

$user_id = $_SESSION['user_id'];
$account_obj = new Account($conn);
$accounts = $account_obj->getByUserId($user_id);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account_id = intval($_POST['account_id'] ?? 0);
    $bill_name = sanitize($_POST['bill_name'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $due_date = sanitize($_POST['due_date'] ?? '');
    
    if ($account_id === 0) {
        $error = 'Please select an account!';
    } elseif (empty($bill_name) || $amount <= 0) {
        $error = 'All fields are required!';
    } else {
        // Verify account
        $account = $account_obj->getById($account_id);
        if (!$account || $account['user_id'] != $user_id) {
            $error = 'Invalid account!';
        } elseif (!$account_obj->hasSufficientBalance($account_id, $amount)) {
            $error = 'Insufficient balance!';
        } else {
            // Process bill payment
            $account_obj->updateBalance($account_id, -$amount);
            
            $reference = 'BILL' . date('YmdHis') . rand(1000, 9999);
            $query = "INSERT INTO bill_payments (user_id, account_id, bill_name, amount, payment_date, reference_number, due_date) 
                     VALUES (?, ?, ?, ?, NOW(), ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("iisdsss", $user_id, $account_id, $bill_name, $amount, $reference, $due_date);
            
            if ($stmt->execute()) {
                $success = 'Bill payment processed! Reference: ' . $reference;
            } else {
                $error = 'Bill payment failed!';
            }
        }
    }
}

// Get bill history
$query = "SELECT * FROM bill_payments WHERE user_id = ? ORDER BY payment_date DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bills = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill Payments - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .bill-item {
            border-left: 4px solid #667eea;
            padding: 15px;
            margin-bottom: 15px;
            background: white;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Bank System</a>
            <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="mb-4">Bill Payments</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="row">
            <!-- Payment Form -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Pay Bill</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Select Account *</label>
                                <select name="account_id" class="form-control" required>
                                    <option value="">Choose account</option>
                                    <?php foreach ($accounts as $acc): ?>
                                        <option value="<?php echo $acc['id']; ?>">
                                            <?php echo ucfirst($acc['account_type']); ?> - 
                                            Balance: $<?php echo number_format($acc['balance'], 2); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Biller Name *</label>
                                <input type="text" name="bill_name" class="form-control" placeholder="e.g., Electric Company" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Amount *</label>
                                <input type="number" name="amount" step="0.01" min="0" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Due Date</label>
                                <input type="date" name="due_date" class="form-control">
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-check"></i> Pay Bill
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Payment History -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Payment History</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($bills) > 0): ?>
                            <?php foreach ($bills as $bill): ?>
                                <div class="bill-item">
                                    <div class="row align-items-center">
                                        <div class="col-md-8">
                                            <h6><?php echo htmlspecialchars($bill['bill_name']); ?></h6>
                                            <p class="text-muted mb-0 small">
                                                Paid: <?php echo date('M d, Y', strtotime($bill['payment_date'])); ?> | 
                                                Ref: <?php echo htmlspecialchars($bill['reference_number']); ?>
                                            </p>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <h6>$<?php echo number_format($bill['amount'], 2); ?></h6>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">No bill payments yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>