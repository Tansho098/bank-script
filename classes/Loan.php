<?php
class Loan {
    private $conn;
    private $table = 'loans';
    
    public $id;
    public $user_id;
    public $principal_amount;
    public $interest_rate;
    public $loan_term;
    public $monthly_payment;
    public $loan_status;
    public $start_date;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    // Create loan
    public function create() {
        // Calculate monthly payment using amortization formula
        $monthly_rate = $this->interest_rate / 100 / 12;
        $num_payments = $this->loan_term;
        
        if ($monthly_rate === 0) {
            $this->monthly_payment = $this->principal_amount / $num_payments;
        } else {
            $this->monthly_payment = $this->principal_amount * 
                ($monthly_rate * pow(1 + $monthly_rate, $num_payments)) / 
                (pow(1 + $monthly_rate, $num_payments) - 1);
        }
        
        $this->start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime("+$this->loan_term months"));
        $next_payment_date = date('Y-m-d', strtotime("+1 month"));
        
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, principal_amount, interest_rate, loan_term, monthly_payment, remaining_balance, start_date, end_date, next_payment_date) 
                  VALUES 
                  (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bind_param(
            "iddiddsss",
            $this->user_id,
            $this->principal_amount,
            $this->interest_rate,
            $this->loan_term,
            $this->monthly_payment,
            $this->principal_amount,
            $this->start_date,
            $end_date,
            $next_payment_date
        );
        
        return $stmt->execute();
    }
    
    // Get user loans
    public function getByUserId($user_id) {
        $query = "SELECT * FROM " . $this->table . " WHERE user_id = ? ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get loan by ID
    public function getById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Make payment
    public function makePayment($loan_id, $payment_amount) {
        $loan = $this->getById($loan_id);
        
        if (!$loan || $payment_amount <= 0) {
            return false;
        }
        
        // Calculate interest and principal portions
        $monthly_rate = $loan['interest_rate'] / 100 / 12;
        $interest_paid = $loan['remaining_balance'] * $monthly_rate;
        $principal_paid = $payment_amount - $interest_paid;
        $new_remaining_balance = $loan['remaining_balance'] - $principal_paid;
        
        if ($new_remaining_balance < 0) {
            $new_remaining_balance = 0;
        }
        
        // Insert payment record
        $query_payment = "INSERT INTO loan_payments 
                          (loan_id, payment_amount, principal_paid, interest_paid, remaining_balance) 
                          VALUES 
                          (?, ?, ?, ?, ?)";
        
        $stmt_payment = $this->conn->prepare($query_payment);
        $stmt_payment->bind_param(
            "idddd",
            $loan_id,
            $payment_amount,
            $principal_paid,
            $interest_paid,
            $new_remaining_balance
        );
        
        if (!$stmt_payment->execute()) {
            return false;
        }
        
        // Update loan
        $status = ($new_remaining_balance <= 0) ? 'closed' : 'active';
        $next_payment_date = date('Y-m-d', strtotime("+1 month"));
        
        $query_loan = "UPDATE " . $this->table . " 
                       SET remaining_balance = ?, next_payment_date = ?, loan_status = ? 
                       WHERE id = ?";
        
        $stmt_loan = $this->conn->prepare($query_loan);
        $stmt_loan->bind_param("dssi", $new_remaining_balance, $next_payment_date, $status, $loan_id);
        
        return $stmt_loan->execute();
    }
    
    // Get payment history
    public function getPaymentHistory($loan_id) {
        $query = "SELECT * FROM loan_payments WHERE loan_id = ? ORDER BY payment_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $loan_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
?>