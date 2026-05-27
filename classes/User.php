<?php
class User {
    private $conn;
    private $table = 'users';
    
    public $id;
    public $first_name;
    public $last_name;
    public $email;
    public $password;
    public $phone;
    public $address;
    public $city;
    public $state;
    public $zip_code;
    public $date_of_birth;
    public $id_number;
    public $account_status;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    // Register new user
    public function register() {
        $query = "INSERT INTO " . $this->table . " 
                  (first_name, last_name, email, password, phone, address, city, state, zip_code, date_of_birth, id_number) 
                  VALUES 
                  (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        
        $hashed_password = hashPassword($this->password);
        
        $stmt->bind_param(
            "sssssssssss",
            $this->first_name,
            $this->last_name,
            $this->email,
            $hashed_password,
            $this->phone,
            $this->address,
            $this->city,
            $this->state,
            $this->zip_code,
            $this->date_of_birth,
            $this->id_number
        );
        
        return $stmt->execute();
    }
    
    // Login user
    public function login($email, $password) {
        $query = "SELECT * FROM " . $this->table . " WHERE email = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return false;
        }
        
        $user = $result->fetch_assoc();
        
        // Check account status
        if ($user['account_status'] !== 'active') {
            return false;
        }
        
        // Check if account is locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            return false;
        }
        
        // Verify password
        if (!verifyPassword($password, $user['password'])) {
            // Increment login attempts
            $this->incrementLoginAttempts($user['id']);
            return false;
        }
        
        // Reset login attempts on successful login
        $this->resetLoginAttempts($user['id']);
        
        // Update last login
        $this->updateLastLogin($user['id']);
        
        return $user;
    }
    
    // Get user by ID
    public function getById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Check email existence
    public function emailExists($email) {
        $query = "SELECT id FROM " . $this->table . " WHERE email = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        
        return $stmt->get_result()->num_rows > 0;
    }
    
    // Update user profile
    public function updateProfile() {
        $query = "UPDATE " . $this->table . " 
                  SET first_name = ?, last_name = ?, phone = ?, address = ?, city = ?, state = ?, zip_code = ? 
                  WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bind_param(
            "sssssssi",
            $this->first_name,
            $this->last_name,
            $this->phone,
            $this->address,
            $this->city,
            $this->state,
            $this->zip_code,
            $this->id
        );
        
        return $stmt->execute();
    }
    
    // Change password
    public function changePassword($id, $new_password) {
        $query = "UPDATE " . $this->table . " SET password = ? WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        
        $hashed_password = hashPassword($new_password);
        
        $stmt->bind_param("si", $hashed_password, $id);
        
        return $stmt->execute();
    }
    
    // Private helper methods
    private function incrementLoginAttempts($user_id) {
        $query = "UPDATE " . $this->table . " 
                  SET login_attempts = login_attempts + 1,
                      locked_until = IF(login_attempts >= ?, DATE_ADD(NOW(), INTERVAL " . LOCK_TIME . " SECOND), NULL)
                  WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $max_attempts = MAX_LOGIN_ATTEMPTS;
        $stmt->bind_param("ii", $max_attempts, $user_id);
        
        return $stmt->execute();
    }
    
    private function resetLoginAttempts($user_id) {
        $query = "UPDATE " . $this->table . " SET login_attempts = 0, locked_until = NULL WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        
        return $stmt->execute();
    }
    
    private function updateLastLogin($user_id) {
        $query = "UPDATE " . $this->table . " SET last_login = NOW() WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        
        return $stmt->execute();
    }
}
?>