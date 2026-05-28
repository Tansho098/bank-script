<?php
require_once '../config/init.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_investment') {
        $investment_type = sanitize($_POST['investment_type'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $purchase_price = floatval($_POST['purchase_price'] ?? 0);
        
        if ($amount <= 0 || $purchase_price <= 0) {
            $error = 'Invalid investment details!';
        } else {
            $query = "INSERT INTO investments (user_id, investment_type, quantity, purchase_price, current_price, purchase_date) 
                     VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("isiddd", $user_id, $investment_type, $amount, $purchase_price, $purchase_price);
            
            if ($stmt->execute()) {
                $success = 'Investment added successfully!';
            } else {
                $error = 'Failed to add investment.';
            }
        }
    }
}

// Get user's investments
$query = "SELECT * FROM investments WHERE user_id = ? ORDER BY purchase_date DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$investments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$total_invested = 0;
$total_current_value = 0;

foreach ($investments as $inv) {
    $total_invested += $inv['quantity'] * $inv['purchase_price'];
    $total_current_value += $inv['quantity'] * $inv['current_price'];
}

$total_gain_loss = $total_current_value - $total_invested;
$gain_loss_percentage = $total_invested > 0 ? ($total_gain_loss / $total_invested) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investment Portfolio - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .portfolio-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .stat-value {
            font-size: 2em;
            font-weight: bold;
        }
        .investment-item {
            border-left: 4px solid #667eea;
            padding: 15px;
            margin-bottom: 15px;
            background: white;
            border-radius: 5px;
        }
        .gain {
            color: #28a745;
        }
        .loss {
            color: #dc3545;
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
        <h2 class="mb-4">Investment Portfolio</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Portfolio Overview -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="portfolio-card text-center">
                    <p class="mb-0">Total Invested</p>
                    <div class="stat-value">$<?php echo number_format($total_invested, 2); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="portfolio-card text-center">
                    <p class="mb-0">Current Value</p>
                    <div class="stat-value">$<?php echo number_format($total_current_value, 2); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="portfolio-card text-center <?php echo $total_gain_loss >= 0 ? 'gain' : 'loss'; ?>">
                    <p class="mb-0">Gain/Loss</p>
                    <div class="stat-value">$<?php echo number_format($total_gain_loss, 2); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="portfolio-card text-center <?php echo $gain_loss_percentage >= 0 ? 'gain' : 'loss'; ?>">
                    <p class="mb-0">Return %</p>
                    <div class="stat-value"><?php echo number_format($gain_loss_percentage, 2); ?>%</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Add Investment -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Add Investment</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="add_investment">
                            
                            <div class="mb-3">
                                <label class="form-label">Investment Type *</label>
                                <select name="investment_type" class="form-control" required>
                                    <option value="">Select type</option>
                                    <option value="stocks">Stocks</option>
                                    <option value="bonds">Bonds</option>
                                    <option value="mutual_funds">Mutual Funds</option>
                                    <option value="crypto">Cryptocurrency</option>
                                    <option value="real_estate">Real Estate</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Quantity *</label>
                                <input type="number" name="amount" step="0.01" min="0" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Purchase Price *</label>
                                <input type="number" name="purchase_price" step="0.01" min="0" class="form-control" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-plus"></i> Add Investment
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Investments List -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Your Investments</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($investments) > 0): ?>
                            <?php foreach ($investments as $inv): ?>
                                <?php 
                                $inv_gain_loss = ($inv['quantity'] * $inv['current_price']) - ($inv['quantity'] * $inv['purchase_price']);
                                $inv_gain_loss_pct = $inv['purchase_price'] > 0 ? ($inv_gain_loss / ($inv['quantity'] * $inv['purchase_price'])) * 100 : 0;
                                ?>
                                <div class="investment-item">
                                    <div class="row align-items-center">
                                        <div class="col-md-6">
                                            <h6><?php echo ucfirst(str_replace('_', ' ', $inv['investment_type'])); ?></h6>
                                            <p class="text-muted mb-2">
                                                Qty: <?php echo number_format($inv['quantity'], 2); ?> | 
                                                Bought: <?php echo date('M d, Y', strtotime($inv['purchase_date'])); ?>
                                            </p>
                                            <p class="mb-0">
                                                Invested: $<?php echo number_format($inv['quantity'] * $inv['purchase_price'], 2); ?>
                                            </p>
                                        </div>
                                        <div class="col-md-6 text-end">
                                            <h6>Current Value: $<?php echo number_format($inv['quantity'] * $inv['current_price'], 2); ?></h6>
                                            <p class="<?php echo $inv_gain_loss >= 0 ? 'gain' : 'loss'; ?>">
                                                <?php echo $inv_gain_loss >= 0 ? '+' : ''; ?>$<?php echo number_format($inv_gain_loss, 2); ?> 
                                                (<?php echo $inv_gain_loss >= 0 ? '+' : ''; ?><?php echo number_format($inv_gain_loss_pct, 2); ?>%)
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">No investments yet. Start investing using the form on the left!</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>