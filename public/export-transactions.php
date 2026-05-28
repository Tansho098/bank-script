<?php
require_once '../config/init.php';
requireLogin();

require_once '../classes/Transaction.php';

$user_id = $_SESSION['user_id'];
$transaction_obj = new Transaction($conn);

// Get user's accounts first
$query = "SELECT id FROM accounts WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$accounts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$account_ids = array_column($accounts, 'id');

$format = $_GET['format'] ?? 'pdf';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$where_clause = "WHERE (from_account_id IN (" . implode(',', $account_ids ?: [0]) . ") OR to_account_id IN (" . implode(',', $account_ids ?: [0]) . ")) AND DATE(created_at) BETWEEN ? AND ?";

$query = "SELECT * FROM transactions $where_clause ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if ($format === 'pdf') {
    // Generate PDF
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="transaction-report-' . date('Y-m-d') . '.pdf"');
    
    $html = '<html><body>';
    $html .= '<h2>Transaction Report</h2>';
    $html .= '<p>From: ' . $start_date . ' To: ' . $end_date . '</p>';
    $html .= '<table border="1" width="100%">';
    $html .= '<tr><th>Date</th><th>Type</th><th>Amount</th><th>Status</th></tr>';
    
    foreach ($transactions as $txn) {
        $html .= '<tr>';
        $html .= '<td>' . date('M d, Y H:i', strtotime($txn['created_at'])) . '</td>';
        $html .= '<td>' . ucfirst($txn['transaction_type']) . '</td>';
        $html .= '<td>$' . number_format($txn['amount'], 2) . '</td>';
        $html .= '<td>' . ucfirst($txn['status']) . '</td>';
        $html .= '</tr>';
    }
    
    $html .= '</table></body></html>';
    echo $html;
} elseif ($format === 'csv') {
    // Generate CSV
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="transaction-report-' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date', 'Type', 'Amount', 'Status']);
    
    foreach ($transactions as $txn) {
        fputcsv($output, [
            date('M d, Y H:i', strtotime($txn['created_at'])),
            ucfirst($txn['transaction_type']),
            number_format($txn['amount'], 2),
            ucfirst($txn['status'])
        ]);
    }
    
    fclose($output);
}
?>