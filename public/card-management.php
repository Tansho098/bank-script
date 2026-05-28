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
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_card') {
        $account_id = intval($_POST['account_id'] ?? 0);
        $card_holder = sanitize($_POST['card_holder'] ?? '');
        $card_type = sanitize($_POST['card_type'] ?? '');
        
        // Verify account
        $account = $account_obj->getById($account_id);
        if (!$account || $account['user_id'] != $user_id) {
            $error = 'Invalid account!';
        } else {
            // Generate card number
            $card_number = rand(1000, 9999) . rand(1000, 9999) . rand(1000, 9999) . rand(1000, 9999);
            $cvv = rand(100, 999);
            $exp_date = date('m/Y', strtotime('+5 years'));
            
            $query = "INSERT INTO cards (user_id, account_id, card_holder, card_type, card_number, cvv, expiry_date) 
                     VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("iisssis", $user_id, $account_id, $card_holder, $card_type, $card_number, $cvv, $exp_date);
            
            if ($stmt->execute()) {
                $success = "Card created! Number: ****" . substr($card_number, -4);
            } else {
                $error = 'Failed to create card.';
            }
        }
    }
}

// Get user's cards
$query = "SELECT * FROM cards WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cards = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card Management - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card-item {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            min-height: 200px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .card-number {
            font-size: 1.5em;
            letter-spacing: 2px;
            margin: 20px 0;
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
        <h2 class="mb-4">Card Management</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="row">
            <!-- Add Card Form -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Request Card</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="add_card">
                            
                            <div class="mb-3">
                                <label class="form-label">Select Account *</label>
                                <select name="account_id" class="form-control" required>
                                    <option value="">Choose account</option>
                                    <?php foreach ($accounts as $acc): ?>
                                        <option value="<?php echo $acc['id']; ?>">
                                            <?php echo ucfirst($acc['account_type']); ?> - <?php echo $acc['account_number']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Card Holder Name *</label>
                                <input type="text" name="card_holder" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Card Type *</label>
                                <select name="card_type" class="form-control" required>
                                    <option value="debit">Debit Card</option>
                                    <option value="credit">Credit Card</option>
                                    <option value="virtual">Virtual Card</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-success w-100">
                                <i class="fas fa-plus"></i> Request Card
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Cards Display -->
            <div class="col-md-8">
                <h5 class="mb-3">Your Cards</h5>
                <?php if (count($cards) > 0): ?>
                    <?php foreach ($cards as $card): ?>
                        <div class="card-item">
                            <div>
                                <p class="mb-0"><?php echo htmlspecialchars($card['card_holder']); ?></p>
                                <p class="text-uppercase" style="font-size: 0.8em;"><?php echo ucfirst($card['card_type']); ?> Card</p>
                            </div>
                            <div class="card-number">**** **** **** <?php echo substr($card['card_number'], -4); ?></div>
                            <div class="row">
                                <div class="col-6">
                                    <small>Valid Thru</small>
                                    <p><?php echo $card['expiry_date']; ?></p>
                                </div>
                                <div class="col-6 text-end">
                                    <small>CVV</small>
                                    <p>***</p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">No cards yet. Request one using the form on the left.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>