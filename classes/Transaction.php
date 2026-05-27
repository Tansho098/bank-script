<?php
class Transaction {
    private $conn;
    private $table = 'transactions';
    
    public $id;
    public $from_account_id;
    public $to_account_id;
    public $transaction_type;
    public $amount;
    public $description;
    public $status;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    // Create transaction
    public function create() {
        $this->reference_number = $this->generateReferenceNumber();
        
        $query = "INSERT INTO " . $this->table . " 
                  (from_account_id, to_account_id, transaction_type, amount, description, status, reference_number) 
                  VALUES 
                  (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bind_param(
            "iisdsss",
            $this->from_account_id,
            $this->to_account_id,
            $this->transaction_type,
            $this->amount,
            $this->description,
            $this->status,
            $this->reference_number
        );
        
        return $stmt->execute();
    }
    
    // Get transaction by ID
    public function getById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Get account transactions
    public function getByAccountId($account_id, $limit = 50, $offset = 0) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE from_account_id = ? OR to_account_id = ? 
                  ORDER BY created_at DESC 
                  LIMIT ? OFFSET ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iiii", $account_id, $account_id, $limit, $offset);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Deposit
    public function deposit($account_id, $amount, $description = '') {
        $this->from_account_id = null;
        $this->to_account_id = $account_id;
        $this->transaction_type = 'deposit';
        $this->amount = $amount;
        $this->description = $description ?: 'Deposit';
        $this->status = 'completed';
        
        return $this->create();
    }
    
    // Withdrawal
    public function withdrawal($account_id, $amount, $description = '') {
        $this->from_account_id = $account_id;
        $this->to_account_id = null;
        $this->transaction_type = 'withdrawal';
        $this->amount = $amount;
        $this->description = $description ?: 'Withdrawal';
        $this->status = 'completed';
        
        return $this->create();
    }
    
    // Transfer
    public function transfer($from_account_id, $to_account_id, $amount, $description = '') {
        $this->from_account_id = $from_account_id;
        $this->to_account_id = $to_account_id;
        $this->transaction_type = 'transfer';
        $this->amount = $amount;
        $this->description = $description ?: 'Transfer';
        $this->status = 'completed';
        
        return $this->create();
    }
    
    // Get account balance
    public function getBalance($account_id) {
        $query = "SELECT SUM(CASE 
                    WHEN transaction_type IN ('deposit', 'transfer') AND to_account_id = ? THEN amount
                    WHEN transaction_type IN ('withdrawal') AND from_account_id = ? THEN -amount
                    WHEN transaction_type = 'transfer' AND from_account_id = ? THEN -amount
                    ELSE 0
                  END) as balance FROM " . $this->table;
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iii", $account_id, $account_id, $account_id);
        $stmt->execute();
        
        $result = $stmt->get_result()->fetch_assoc();
        return $result['balance'] ?? 0;
    }
    
    // Generate reference number
    private function generateReferenceNumber() {
        return 'TXN' . date('YmdHis') . rand(1000, 9999);
    }
}
?>