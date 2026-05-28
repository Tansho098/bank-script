<?php
require_once '../config/init.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';
$support_tickets = [];

// Create ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $subject = sanitize($_POST['subject'] ?? '');
        $category = sanitize($_POST['category'] ?? '');
        $message = sanitize($_POST['message'] ?? '');
        $priority = sanitize($_POST['priority'] ?? 'medium');
        
        if (empty($subject) || empty($category) || empty($message)) {
            $error = 'All fields are required!';
        } else {
            $ticket_number = 'TKT' . date('YmdHis') . rand(1000, 9999);
            $query = "INSERT INTO support_tickets (user_id, ticket_number, subject, category, message, priority) 
                     VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("isssss", $user_id, $ticket_number, $subject, $category, $message, $priority);
            
            if ($stmt->execute()) {
                $success = 'Support ticket created successfully! Ticket #: ' . $ticket_number;
            } else {
                $error = 'Failed to create ticket.';
            }
        }
    }
}

// Get user's tickets
$query = "SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$support_tickets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Tickets - Bank System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .ticket-item {
            border-left: 4px solid #667eea;
            padding: 15px;
            margin-bottom: 15px;
            background: white;
            border-radius: 5px;
        }
        .priority-high {
            border-left-color: #dc3545;
        }
        .priority-medium {
            border-left-color: #ffc107;
        }
        .priority-low {
            border-left-color: #28a745;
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
        <h2 class="mb-4">Support Tickets</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="row">
            <!-- Create Ticket -->
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Create New Ticket</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="create">
                            
                            <div class="mb-3">
                                <label class="form-label">Subject *</label>
                                <input type="text" name="subject" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Category *</label>
                                <select name="category" class="form-control" required>
                                    <option value="">Select category</option>
                                    <option value="technical">Technical Issue</option>
                                    <option value="billing">Billing Issue</option>
                                    <option value="account">Account Issue</option>
                                    <option value="security">Security Issue</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Priority *</label>
                                <select name="priority" class="form-control" required>
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Message *</label>
                                <textarea name="message" class="form-control" rows="5" required></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-plus"></i> Create Ticket
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tickets List -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Your Tickets</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($support_tickets) > 0): ?>
                            <?php foreach ($support_tickets as $ticket): ?>
                                <div class="ticket-item priority-<?php echo $ticket['priority']; ?>">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <h6><?php echo htmlspecialchars($ticket['subject']); ?></h6>
                                            <p class="text-muted mb-2 small">
                                                Ticket #<?php echo htmlspecialchars($ticket['ticket_number']); ?> | 
                                                <?php echo date('M d, Y H:i A', strtotime($ticket['created_at'])); ?>
                                            </p>
                                            <p class="mb-0" style="font-size: 0.9em;"><?php echo htmlspecialchars(substr($ticket['message'], 0, 100)); ?>...</p>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <span class="badge bg-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span>
                                            <span class="badge bg-secondary"><?php echo ucfirst($ticket['status']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">No tickets yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>