<?php
class Account {
    private $conn;
    private $table = 'accounts';
    
    public $id;
    public $user_id;
    public $account_number;
    public $account_type;
    public $balance;
    public $interest_rate;
    public $account_status;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    // Create new account
    public function create() {
        $this->account_number = $this->generateAccountNumber();
        
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, account_number, account_type, balance, interest_rate) 
                  VALUES 
                  (?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bind_param(
            "issdd",
            $this->user_id,
            $this->account_number,
            $this->account_type,
            $this->balance,
            $this->interest_rate
        );
        
        return $stmt->execute();
    }
    
    // Get account by ID
    public function getById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Get all accounts for user
    public function getByUserId($user_id) {
        $query = "SELECT * FROM " . $this->table . " WHERE user_id = ? AND account_status = 'active'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get account by account number
    public function getByAccountNumber($account_number) {
        $query = "SELECT * FROM " . $this->table . " WHERE account_number = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $account_number);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Update balance
    public function updateBalance($id, $amount) {
        $query = "UPDATE " . $this->table . " SET balance = balance + ? WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("di", $amount, $id);
        
        return $stmt->execute();
    }
    
    // Check sufficient balance
    public function hasSufficientBalance($id, $amount) {
        $query = "SELECT balance FROM " . $this->table . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        return $result && $result['balance'] >= $amount;
    }
    
    // Close account
    public function closeAccount($id) {
        $query = "UPDATE " . $this->table . " SET account_status = 'closed' WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        
        return $stmt->execute();
    }
    
    // Generate unique account number
    private function generateAccountNumber() {
        $prefix = substr(date('Y'), 2);
        $random = rand(100000000, 999999999);
        return $prefix . $random;
    }
}
?>