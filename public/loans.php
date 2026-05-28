<?php
require_once '../config/init.php';
requireLogin();

require_once '../classes/Loan.php';

$user_id = $_SESSION['user_id'];
$loan_obj = new Loan($conn);
$loans = $loan_obj->getByUserId($user_id);
$error = '';
$success = '';

// Handle new loan application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply') {
    $principal = floatval($_POST['principal_amount'] ?? 0);
    $interest_rate = floatval($_POST['interest_rate'] ?? 0);
    $loan_term = intval($_POST['loan_term'] ?? 0);
    
    if ($principal <= 0) {
        $error = 'Principal amount must be greater than 0!';
    } elseif ($interest_rate < 0 || $interest_rate > 30) {
        $error = 'Interest rate must be between 0 and 30!';
    } elseif ($loan_term <= 0 || $loan_term > 360) {
        $error = 'Loan term must be between 1 and 360 months!';
    } else {
        $loan_obj->user_id = $user_id;
        $loan_obj->principal_amount = $principal;
        $loan_obj->interest_rate = $interest_rate;
        $loan_obj->loan_term = $loan_term;
        
        if ($loan_obj->create()) {
            $success = 'Loan application submitted successfully!';
            // Refresh loans list
            $loans = $loan_obj->getByUserId($user_id);
        } else {
            $error = 'Failed to apply for loan. Please try again.';
        }
    }
}

// Handle loan payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pay') {
    $loan_id = intval($_POST['loan_id'] ?? 0);
    $payment_amount = floatval($_POST['payment_amount'] ?? 0);
    
    if ($loan_id === 0) {
        $error = 'Invalid loan!';
    } elseif ($payment_amount <= 0) {
        $error = 'Payment amount must be greater than 0!';
    } else {
        if ($loan_obj->makePayment($loan_id, $payment_amount)) {
            $success = 'Payment successful! Amount: $' . number_format($payment_amount, 2);
            $loans = $loan_obj->getByUserId($user_id);
        } else {
            $error = 'Payment failed! Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loans - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .loan-card {
            border-left: 4px solid #667eea;
            margin-bottom: 20px;
        }
        .loan-status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
        }
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        .status-closed {
            background-color: #d1ecf1;
            color: #0c5460;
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
        <div class="row mb-4">
            <div class="col-md-12">
                <h2>Loan Management</h2>
            </div>
        </div>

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

        <!-- Apply for Loan Section -->
        <div class="row mb-5">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-plus"></i> Apply for New Loan</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="apply">
                            
                            <div class="mb-3">
                                <label class="form-label">Principal Amount *</label>
                                <input type="number" name="principal_amount" step="0.01" min="0" class="form-control" placeholder="Enter amount" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Interest Rate (%) *</label>
                                <input type="number" name="interest_rate" step="0.01" min="0" max="30" class="form-control" placeholder="0 - 30%" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Loan Term (Months) *</label>
                                <input type="number" name="loan_term" min="1" max="360" class="form-control" placeholder="1 - 360 months" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-paper-plane"></i> Apply for Loan
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Loan Calculator -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-calculator"></i> Loan Calculator</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Principal Amount</label>
                            <input type="number" id="calcPrincipal" step="0.01" min="0" class="form-control" placeholder="Enter amount">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Interest Rate (%)</label>
                            <input type="number" id="calcRate" step="0.01" min="0" max="30" class="form-control" placeholder="Enter rate">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Loan Term (Months)</label>
                            <input type="number" id="calcTerm" min="1" max="360" class="form-control" placeholder="Enter months">
                        </div>
                        
                        <button type="button" class="btn btn-info w-100 mb-3" onclick="calculateLoan()">
                            Calculate Monthly Payment
                        </button>
                        
                        <div id="calcResult" class="alert alert-info" style="display: none;">
                            <p class="mb-1"><strong>Monthly Payment:</strong> <span id="monthlyPayment">$0.00</span></p>
                            <p class="mb-0"><strong>Total Interest:</strong> <span id="totalInterest">$0.00</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Loans -->
        <div class="row">
            <div class="col-md-12">
                <h4 class="mb-4">Your Loans</h4>
                
                <?php if (count($loans) > 0): ?>
                    <?php foreach ($loans as $loan): ?>
                        <div class="card loan-card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <h6 class="card-title">
                                            Loan #<?php echo $loan['id']; ?>
                                            <span class="loan-status status-<?php echo $loan['loan_status']; ?>">
                                                <?php echo ucfirst($loan['loan_status']); ?>
                                            </span>
                                        </h6>
                                        <p class="mb-2">
                                            <strong>Principal:</strong> $<?php echo number_format($loan['principal_amount'], 2); ?> | 
                                            <strong>Rate:</strong> <?php echo $loan['interest_rate']; ?>% | 
                                            <strong>Term:</strong> <?php echo $loan['loan_term']; ?> months
                                        </p>
                                        <p class="mb-2">
                                            <strong>Monthly Payment:</strong> $<?php echo number_format($loan['monthly_payment'], 2); ?> | 
                                            <strong>Remaining Balance:</strong> $<?php echo number_format($loan['remaining_balance'], 2); ?>
                                        </p>
                                        <p class="text-muted mb-0">
                                            <strong>Next Payment Date:</strong> <?php echo date('M d, Y', strtotime($loan['next_payment_date'])); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <?php if ($loan['loan_status'] === 'active'): ?>
                                            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#paymentModal<?php echo $loan['id']; ?>">
                                                <i class="fas fa-money-bill-wave"></i> Make Payment
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#historyModal<?php echo $loan['id']; ?>">
                                            <i class="fas fa-history"></i> History
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Modal -->
                        <div class="modal fade" id="paymentModal<?php echo $loan['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Make Payment - Loan #<?php echo $loan['id']; ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="action" value="pay">
                                            <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
                                            
                                            <div class="mb-3">
                                                <p><strong>Remaining Balance:</strong> $<?php echo number_format($loan['remaining_balance'], 2); ?></p>
                                                <p><strong>Minimum Payment:</strong> $<?php echo number_format($loan['monthly_payment'], 2); ?></p>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Payment Amount *</label>
                                                <input type="number" name="payment_amount" step="0.01" min="0" class="form-control" value="<?php echo $loan['monthly_payment']; ?>" required>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-success">Submit Payment</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- History Modal -->
                        <div class="modal fade" id="historyModal<?php echo $loan['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Payment History - Loan #<?php echo $loan['id']; ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <?php 
                                        $payments = $loan_obj->getPaymentHistory($loan['id']);
                                        if (count($payments) > 0):
                                        ?>
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Date</th>
                                                        <th>Principal</th>
                                                        <th>Interest</th>
                                                        <th>Total Payment</th>
                                                        <th>Balance</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($payments as $payment): ?>
                                                        <tr>
                                                            <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                                            <td>$<?php echo number_format($payment['principal_paid'], 2); ?></td>
                                                            <td>$<?php echo number_format($payment['interest_paid'], 2); ?></td>
                                                            <td>$<?php echo number_format($payment['payment_amount'], 2); ?></td>
                                                            <td>$<?php echo number_format($payment['remaining_balance'], 2); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        <?php else: ?>
                                            <p class="text-muted">No payments made yet.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> You don't have any loans yet. Apply for one using the form above.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
    <script>
        function calculateLoan() {
            const principal = parseFloat(document.getElementById('calcPrincipal').value) || 0;
            const rate = parseFloat(document.getElementById('calcRate').value) || 0;
            const term = parseInt(document.getElementById('calcTerm').value) || 0;
            
            if (principal <= 0 || term <= 0) {
                alert('Please enter valid values');
                return;
            }
            
            const monthlyRate = rate / 100 / 12;
            let monthlyPayment;
            
            if (monthlyRate === 0) {
                monthlyPayment = principal / term;
            } else {
                monthlyPayment = principal * (monthlyRate * Math.pow(1 + monthlyRate, term)) / (Math.pow(1 + monthlyRate, term) - 1);
            }
            
            const totalPayment = monthlyPayment * term;
            const totalInterest = totalPayment - principal;
            
            document.getElementById('monthlyPayment').textContent = '$' + monthlyPayment.toFixed(2);
            document.getElementById('totalInterest').textContent = '$' + totalInterest.toFixed(2);
            document.getElementById('calcResult').style.display = 'block';
        }
    </script>
</body>
</html>