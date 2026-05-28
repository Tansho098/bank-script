<?php
require_once '../config/init.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_budget') {
        $category = sanitize($_POST['category'] ?? '');
        $monthly_limit = floatval($_POST['monthly_limit'] ?? 0);
        
        if (empty($category) || $monthly_limit <= 0) {
            $error = 'All fields are required!';
        } else {
            $query = "INSERT INTO budgets (user_id, category, monthly_limit) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("isd", $user_id, $category, $monthly_limit);
            
            if ($stmt->execute()) {
                $success = 'Budget created successfully!';
            } else {
                $error = 'Failed to create budget.';
            }
        }
    }
}

// Get user's budgets
$query = "SELECT * FROM budgets WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$budgets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget Management - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .budget-item {
            border-left: 4px solid #667eea;
            padding: 15px;
            margin-bottom: 15px;
            background: white;
            border-radius: 5px;
        }
        .progress-bar-warning {
            background-color: #ffc107;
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
        <h2 class="mb-4">Budget Management</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="row">
            <!-- Create Budget -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Create Budget</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="add_budget">
                            
                            <div class="mb-3">
                                <label class="form-label">Category *</label>
                                <select name="category" class="form-control" required>
                                    <option value="">Select category</option>
                                    <option value="groceries">Groceries</option>
                                    <option value="utilities">Utilities</option>
                                    <option value="entertainment">Entertainment</option>
                                    <option value="dining">Dining Out</option>
                                    <option value="shopping">Shopping</option>
                                    <option value="transportation">Transportation</option>
                                    <option value="healthcare">Healthcare</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Monthly Limit *</label>
                                <input type="number" name="monthly_limit" step="0.01" min="0" class="form-control" placeholder="$0.00" required>
                            </div>
                            
                            <button type="submit" class="btn btn-success w-100">
                                <i class="fas fa-plus"></i> Create Budget
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Budgets List -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Your Budgets</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($budgets) > 0): ?>
                            <?php foreach ($budgets as $budget): ?>
                                <?php
                                // Get spending for this category this month
                                $spending = 0; // You would calculate this from transactions
                                $percentage = min(($spending / $budget['monthly_limit']) * 100, 100);
                                ?>
                                <div class="budget-item">
                                    <div class="d-flex justify-content-between mb-2">
                                        <h6><?php echo ucfirst(str_replace('_', ' ', $budget['category'])); ?></h6>
                                        <small class="text-muted">$<?php echo number_format($spending, 2); ?> / $<?php echo number_format($budget['monthly_limit'], 2); ?></small>
                                    </div>
                                    <div class="progress" role="progressbar" aria-valuenow="<?php echo $percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar <?php echo $percentage > 80 ? 'bg-danger' : ($percentage > 50 ? 'bg-warning' : 'bg-success'); ?>" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <small class="text-muted"><?php echo round($percentage, 1); ?>% used</small>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">No budgets yet. Create one to start tracking your spending!</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>