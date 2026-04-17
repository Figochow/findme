<?php
/**
 * Database Configuration and Connection Class
 * Sistem Lost & Found
 */

class Database {
    // Database credentials
    private $host = "localhost";
    private $db_name = "lost_and_found";
    private $username = "root";
    private $password = "";
    private $conn;
    
    /**
     * Constructor - Bisa override credentials
     */
    public function __construct($host = null, $db_name = null, $username = null, $password = null) {
        if ($host) $this->host = $host;
        if ($db_name) $this->db_name = $db_name;
        if ($username) $this->username = $username;
        if ($password) $this->password = $password;
    }
    
    /**
     * Get database connection
     * @return mysqli
     */
    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->db_name);
            
            // Check connection
            if ($this->conn->connect_error) {
                throw new Exception("Connection failed: " . $this->conn->connect_error);
            }
            
            // Set charset to UTF-8
            $this->conn->set_charset("utf8mb4");
            
            // Set timezone
            $this->conn->query("SET time_zone = '+07:00'");
            
        } catch(Exception $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            return null;
        }
        
        return $this->conn;
    }
    
    /**
     * Close database connection
     */
    public function closeConnection() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}

/**
 * Class untuk mengelola data Users
 */
class User {
    private $conn;
    private $table_name = "users";
    
    // User properties
    public $id;
    public $username;
    public $email;
    public $full_name;
    public $phone_number;
    public $role;
    public $is_active;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Login user
     */
    public function login($username, $password) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE (username = ? OR email = ?) AND is_active = 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            // Verify password (gunakan password_verify jika password di-hash)
            if (password_verify($password, $row['password'])) {
                $this->id = $row['id'];
                $this->username = $row['username'];
                $this->email = $row['email'];
                $this->full_name = $row['full_name'];
                $this->phone_number = $row['phone_number'];
                $this->role = $row['role'];
                
                // Update last login
                $this->updateLastLogin($this->id);
                
                // Log activity
                $this->logActivity($this->id, 'LOGIN', 'User login successful');
                
                return $row;
            }
        }
        
        return false;
    }
    
    /**
     * Register new user
     */
    public function register($data) {
        // Check if username or email already exists
        $check_query = "SELECT id FROM " . $this->table_name . " 
                        WHERE username = ? OR email = ?";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bind_param("ss", $data['username'], $data['email']);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            return ['success' => false, 'message' => 'Username atau email sudah terdaftar'];
        }
        
        // Hash password
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Insert new user
        $query = "INSERT INTO " . $this->table_name . " 
                  (username, password, email, full_name, phone_number, address, role) 
                  VALUES (?, ?, ?, ?, ?, ?, 'user')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ssssss", 
            $data['username'], 
            $hashed_password, 
            $data['email'], 
            $data['full_name'], 
            $data['phone_number'], 
            $data['address']
        );
        
        if ($stmt->execute()) {
            $user_id = $stmt->insert_id;
            $this->logActivity($user_id, 'REGISTER', 'New user registered');
            return ['success' => true, 'message' => 'Registrasi berhasil', 'user_id' => $user_id];
        }
        
        return ['success' => false, 'message' => 'Registrasi gagal: ' . $stmt->error];
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($id) {
        $query = "SELECT id, username, email, full_name, phone_number, address, role, 
                         profile_picture, created_at, last_login 
                  FROM " . $this->table_name . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
    
    /**
     * Update last login
     */
    private function updateLastLogin($user_id) {
        $query = "UPDATE " . $this->table_name . " SET last_login = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
    }
    
    /**
     * Log user activity
     */
    private function logActivity($user_id, $action, $description) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $query = "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) 
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("issss", $user_id, $action, $description, $ip_address, $user_agent);
        $stmt->execute();
    }
}

/**
 * Class untuk mengelola data Items (Barang)
 */
class Item {
    private $conn;
    private $table_name = "items";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Get all items with filters
     */
    public function getAllItems($filters = []) {
        $query = "SELECT i.*, c.name as category_name, c.icon as category_icon,
                         u.full_name as reported_by_name
                  FROM " . $this->table_name . " i
                  LEFT JOIN categories c ON i.category_id = c.id
                  LEFT JOIN users u ON i.reported_by = u.id
                  WHERE 1=1";
        
        $params = [];
        $types = "";
        
        // Apply filters
        if (!empty($filters['category'])) {
            $query .= " AND i.category_id = ?";
            $params[] = $filters['category'];
            $types .= "i";
        }
        
        if (!empty($filters['status'])) {
            $query .= " AND i.status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }
        
        if (!empty($filters['search'])) {
            $query .= " AND (i.name LIKE ? OR i.description LIKE ?)";
            $search_term = "%" . $filters['search'] . "%";
            $params[] = $search_term;
            $params[] = $search_term;
            $types .= "ss";
        }
        
        if (!empty($filters['date_from'])) {
            $query .= " AND i.date_found >= ?";
            $params[] = $filters['date_from'];
            $types .= "s";
        }
        
        if (!empty($filters['date_to'])) {
            $query .= " AND i.date_found <= ?";
            $params[] = $filters['date_to'];
            $types .= "s";
        }
        
        $query .= " ORDER BY i.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        
        return $items;
    }
    
    /**
     * Get single item by ID
     */
    public function getItemById($id) {
        $query = "SELECT i.*, c.name as category_name, c.icon as category_icon,
                         u.full_name as reported_by_name, u.email as reported_by_email,
                         u.phone_number as reported_by_phone
                  FROM " . $this->table_name . " i
                  LEFT JOIN categories c ON i.category_id = c.id
                  LEFT JOIN users u ON i.reported_by = u.id
                  WHERE i.id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
    
    /**
     * Add new item
     */
    public function addItem($data, $reported_by) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (name, category_id, description, location_found, train_carriage, 
                   date_found, time_found, image_url, reported_by, notes) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sissssssis", 
            $data['name'],
            $data['category_id'],
            $data['description'],
            $data['location_found'],
            $data['train_carriage'],
            $data['date_found'],
            $data['time_found'],
            $data['image_url'],
            $reported_by,
            $data['notes']
        );
        
        if ($stmt->execute()) {
            $item_id = $stmt->insert_id;
            
            // Log activity
            $this->logActivity($reported_by, 'ADD_ITEM', 'Menambahkan item baru: ' . $data['name']);
            
            // Create notification for admins
            $this->notifyAdmins('Barang Baru Ditambahkan', 
                'Barang baru "' . $data['name'] . '" telah ditambahkan ke sistem');
            
            return ['success' => true, 'message' => 'Item berhasil ditambahkan', 'item_id' => $item_id];
        }
        
        return ['success' => false, 'message' => 'Gagal menambahkan item: ' . $stmt->error];
    }
    
    /**
     * Update item
     */
    public function updateItem($id, $data) {
        $query = "UPDATE " . $this->table_name . " 
                  SET name = ?, category_id = ?, description = ?, location_found = ?,
                      train_carriage = ?, date_found = ?, time_found = ?, status = ?,
                      image_url = ?, notes = ?
                  WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sissssssssi", 
            $data['name'],
            $data['category_id'],
            $data['description'],
            $data['location_found'],
            $data['train_carriage'],
            $data['date_found'],
            $data['time_found'],
            $data['status'],
            $data['image_url'],
            $data['notes'],
            $id
        );
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Item berhasil diupdate'];
        }
        
        return ['success' => false, 'message' => 'Gagal mengupdate item: ' . $stmt->error];
    }
    
    /**
     * Delete item
     */
    public function deleteItem($id, $user_id) {
        // Check if item has claims
        $check_query = "SELECT id FROM claims WHERE item_id = ? AND status != 'rejected'";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            return ['success' => false, 'message' => 'Tidak dapat menghapus item yang memiliki klaim aktif'];
        }
        
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $this->logActivity($user_id, 'DELETE_ITEM', 'Menghapus item ID: ' . $id);
            return ['success' => true, 'message' => 'Item berhasil dihapus'];
        }
        
        return ['success' => false, 'message' => 'Gagal menghapus item: ' . $stmt->error];
    }
    
    /**
     * Get items statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Total items
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $result = $this->conn->query($query);
        $stats['total'] = $result->fetch_assoc()['total'];
        
        // By status
        $query = "SELECT status, COUNT(*) as count FROM " . $this->table_name . " GROUP BY status";
        $result = $this->conn->query($query);
        $stats['by_status'] = [];
        while ($row = $result->fetch_assoc()) {
            $stats['by_status'][$row['status']] = $row['count'];
        }
        
        // By category
        $query = "SELECT c.name, COUNT(i.id) as count 
                  FROM categories c
                  LEFT JOIN items i ON c.id = i.category_id
                  GROUP BY c.id";
        $result = $this->conn->query($query);
        $stats['by_category'] = [];
        while ($row = $result->fetch_assoc()) {
            $stats['by_category'][$row['name']] = $row['count'];
        }
        
        // Recent items
        $query = "SELECT i.*, c.name as category_name 
                  FROM items i
                  LEFT JOIN categories c ON i.category_id = c.id
                  ORDER BY i.created_at DESC LIMIT 5";
        $result = $this->conn->query($query);
        $stats['recent'] = [];
        while ($row = $result->fetch_assoc()) {
            $stats['recent'][] = $row;
        }
        
        return $stats;
    }
    
    /**
     * Log activity
     */
    private function logActivity($user_id, $action, $description) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $query = "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) 
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("issss", $user_id, $action, $description, $ip_address, $user_agent);
        $stmt->execute();
    }
    
    /**
     * Notify all admins
     */
    private function notifyAdmins($title, $message) {
        $query = "INSERT INTO notifications (user_id, title, message, type)
                  SELECT id, ?, ?, 'info' FROM users WHERE role = 'admin'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $title, $message);
        $stmt->execute();
    }
}

/**
 * Class untuk mengelola data Claims (Klaim)
 */
class Claim {
    private $conn;
    private $table_name = "claims";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Submit new claim
     */
    public function submitClaim($data, $user_id) {
        // Check if item is still available
        $check_query = "SELECT status FROM items WHERE id = ?";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bind_param("i", $data['item_id']);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $item = $check_result->fetch_assoc();
        
        if ($item['status'] != 'available') {
            return ['success' => false, 'message' => 'Barang sudah tidak tersedia untuk diklaim'];
        }
        
        // Check if user already claimed this item
        $check_query = "SELECT id FROM " . $this->table_name . " 
                        WHERE item_id = ? AND user_id = ? AND status != 'rejected'";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bind_param("ii", $data['item_id'], $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            return ['success' => false, 'message' => 'Anda sudah mengajukan klaim untuk barang ini'];
        }
        
        // Insert claim
        $query = "INSERT INTO " . $this->table_name . " 
                  (item_id, user_id, full_name, phone_number, email, carriage_number,
                   found_date, found_time, item_description, ownership_proof, additional_info) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iisssssssss", 
            $data['item_id'],
            $user_id,
            $data['full_name'],
            $data['phone_number'],
            $data['email'],
            $data['carriage_number'],
            $data['found_date'],
            $data['found_time'],
            $data['item_description'],
            $data['ownership_proof'],
            $data['additional_info']
        );
        
        if ($stmt->execute()) {
            $claim_id = $stmt->insert_id;
            
            // Log activity
            $this->logActivity($user_id, 'SUBMIT_CLAIM', 'Mengajukan klaim untuk item ID: ' . $data['item_id']);
            
            // Notify admins
            $this->notifyAdmins('Klaim Baru Masuk', 
                'Ada klaim baru untuk barang yang perlu diverifikasi');
            
            return ['success' => true, 'message' => 'Klaim berhasil diajukan', 'claim_id' => $claim_id];
        }
        
        return ['success' => false, 'message' => 'Gagal mengajukan klaim: ' . $stmt->error];
    }
    
    /**
     * Get all claims with filters
     */
    public function getAllClaims($filters = []) {
        $query = "SELECT c.*, i.name as item_name, i.location_found,
                         u.username, u.full_name as user_full_name
                  FROM " . $this->table_name . " c
                  JOIN items i ON c.item_id = i.id
                  JOIN users u ON c.user_id = u.id
                  WHERE 1=1";
        
        $params = [];
        $types = "";
        
        if (!empty($filters['status'])) {
            $query .= " AND c.status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }
        
        if (!empty($filters['user_id'])) {
            $query .= " AND c.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= "i";
        }
        
        if (!empty($filters['item_id'])) {
            $query .= " AND c.item_id = ?";
            $params[] = $filters['item_id'];
            $types .= "i";
        }
        
        $query .= " ORDER BY c.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $claims = [];
        while ($row = $result->fetch_assoc()) {
            $claims[] = $row;
        }
        
        return $claims;
    }
    
    /**
     * Get claim by ID
     */
    public function getClaimById($id) {
        $query = "SELECT c.*, i.name as item_name, i.description as item_description,
                         i.location_found, i.train_carriage, i.image_url,
                         u.username, u.full_name as user_full_name, u.email as user_email,
                         u.phone_number as user_phone
                  FROM " . $this->table_name . " c
                  JOIN items i ON c.item_id = i.id
                  JOIN users u ON c.user_id = u.id
                  WHERE c.id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
    
    /**
     * Update claim status
     */
    public function updateClaimStatus($claim_id, $status, $admin_id, $notes = '') {
        // Get claim details first
        $claim = $this->getClaimById($claim_id);
        if (!$claim) {
            return ['success' => false, 'message' => 'Claim tidak ditemukan'];
        }
        
        // Update claim status
        $query = "UPDATE " . $this->table_name . " 
                  SET status = ?, reviewed_by = ?, reviewed_at = NOW(), admin_notes = ?
                  WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sisi", $status, $admin_id, $notes, $claim_id);
        
        if ($stmt->execute()) {
            // If approved, update item status
            if ($status == 'approved') {
                $this->updateItemStatus($claim['item_id'], 'claimed', $admin_id);
            }
            
            // Add to claim history
            $this->addClaimHistory($claim_id, $status, $notes, $admin_id);
            
            // Notify user
            $this->notifyUser($claim['user_id'], 'Status Klaim', 
                'Status klaim Anda untuk barang "' . $claim['item_name'] . '" menjadi: ' . $status);
            
            // Log activity
            $this->logActivity($admin_id, 'UPDATE_CLAIM', 
                'Mengupdate status claim ID: ' . $claim_id . ' menjadi ' . $status);
            
            return ['success' => true, 'message' => 'Status klaim berhasil diupdate'];
        }
        
        return ['success' => false, 'message' => 'Gagal mengupdate status: ' . $stmt->error];
    }
    
    /**
     * Update item status
     */
    private function updateItemStatus($item_id, $status, $admin_id) {
        $query = "UPDATE items SET status = ?, verified_by = ?, verification_date = NOW() 
                  WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sii", $status, $admin_id, $item_id);
        $stmt->execute();
    }
    
    /**
     * Add claim history
     */
    private function addClaimHistory($claim_id, $status, $notes, $changed_by) {
        $query = "INSERT INTO claim_history (claim_id, status, notes, changed_by) 
                  VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("issi", $claim_id, $status, $notes, $changed_by);
        $stmt->execute();
    }
    
    /**
     * Get claim history
     */
    public function getClaimHistory($claim_id) {
        $query = "SELECT ch.*, u.full_name as changed_by_name
                  FROM claim_history ch
                  LEFT JOIN users u ON ch.changed_by = u.id
                  WHERE ch.claim_id = ?
                  ORDER BY ch.changed_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $claim_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $history = [];
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
        
        return $history;
    }
    
    /**
     * Get user's claims
     */
    public function getUserClaims($user_id) {
        return $this->getAllClaims(['user_id' => $user_id]);
    }
    
    /**
     * Log activity
     */
    private function logActivity($user_id, $action, $description) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $query = "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) 
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("issss", $user_id, $action, $description, $ip_address, $user_agent);
        $stmt->execute();
    }
    
    /**
     * Notify admins
     */
    private function notifyAdmins($title, $message) {
        $query = "INSERT INTO notifications (user_id, title, message, type)
                  SELECT id, ?, ?, 'info' FROM users WHERE role = 'admin'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $title, $message);
        $stmt->execute();
    }
    
    /**
     * Notify specific user
     */
    private function notifyUser($user_id, $title, $message) {
        $query = "INSERT INTO notifications (user_id, title, message, type) 
                  VALUES (?, ?, ?, 'info')";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iss", $user_id, $title, $message);
        $stmt->execute();
    }
}

/**
 * Class untuk mengelola data Categories
 */
class Category {
    private $conn;
    private $table_name = "categories";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Get all categories
     */
    public function getAllCategories() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY name";
        $result = $this->conn->query($query);
        
        $categories = [];
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
        
        return $categories;
    }
    
    /**
     * Get category by ID
     */
    public function getCategoryById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
    
    /**
     * Add new category
     */
    public function addCategory($name, $description, $icon) {
        $query = "INSERT INTO " . $this->table_name . " (name, description, icon) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sss", $name, $description, $icon);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Kategori berhasil ditambahkan'];
        }
        
        return ['success' => false, 'message' => 'Gagal menambahkan kategori: ' . $stmt->error];
    }
}

/**
 * Class untuk mengelola Notifications
 */
class Notification {
    private $conn;
    private $table_name = "notifications";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Get user notifications
     */
    public function getUserNotifications($user_id, $limit = 10, $unread_only = false) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE user_id = ?";
        
        if ($unread_only) {
            $query .= " AND is_read = 0";
        }
        
        $query .= " ORDER BY created_at DESC LIMIT ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $user_id, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $notifications = [];
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        
        return $notifications;
    }
    
    /**
     * Mark notification as read
     */
    public function markAsRead($notification_id, $user_id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET is_read = 1 
                  WHERE id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $notification_id, $user_id);
        
        return $stmt->execute();
    }
    
    /**
     * Mark all as read
     */
    public function markAllAsRead($user_id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET is_read = 1 
                  WHERE user_id = ? AND is_read = 0";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        
        return $stmt->execute();
    }
    
    /**
     * Get unread count
     */
    public function getUnreadCount($user_id) {
        $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                  WHERE user_id = ? AND is_read = 0";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row['count'];
    }
}

/**
 * Helper functions
 */
class Helper {
    
    /**
     * Sanitize input
     */
    public static function sanitize($input) {
        return htmlspecialchars(strip_tags(trim($input)));
    }
    
    /**
     * Generate random string
     */
    public static function generateRandomString($length = 10) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }
    
    /**
     * Format date
     */
    public static function formatDate($date, $format = 'd F Y') {
        if (empty($date)) return '-';
        return date($format, strtotime($date));
    }
    
    /**
     * Get status badge HTML
     */
    public static function getStatusBadge($status) {
        $badges = [
            'available' => '<span class="badge badge-success">Tersedia</span>',
            'claimed' => '<span class="badge badge-warning">Diklaim</span>',
            'verified' => '<span class="badge badge-info">Terverifikasi</span>',
            'returned' => '<span class="badge badge-primary">Dikembalikan</span>',
            'pending' => '<span class="badge badge-secondary">Menunggu</span>',
            'processing' => '<span class="badge badge-info">Diproses</span>',
            'approved' => '<span class="badge badge-success">Disetujui</span>',
            'rejected' => '<span class="badge badge-danger">Ditolak</span>',
            'completed' => '<span class="badge badge-primary">Selesai</span>'
        ];
        
        return $badges[$status] ?? '<span class="badge badge-secondary">' . $status . '</span>';
    }
    
    /**
     * Upload file
     */
    public static function uploadFile($file, $target_dir = "uploads/") {
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $target_file = $target_dir . time() . '_' . basename($file["name"]);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        // Check if image file is a actual image or fake image
        $check = getimagesize($file["tmp_name"]);
        if ($check === false) {
            return ['success' => false, 'message' => 'File bukan gambar'];
        }
        
        // Check file size (max 5MB)
        if ($file["size"] > 5000000) {
            return ['success' => false, 'message' => 'Ukuran file terlalu besar (maks 5MB)'];
        }
        
        // Allow certain file formats
        if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" 
            && $imageFileType != "gif") {
            return ['success' => false, 'message' => 'Hanya file JPG, JPEG, PNG & GIF yang diizinkan'];
        }
        
        if (move_uploaded_file($file["tmp_name"], $target_file)) {
            return ['success' => true, 'path' => $target_file];
        }
        
        return ['success' => false, 'message' => 'Gagal mengupload file'];
    }
}

/**
 * Session management
 */
class Session {
    
    public static function start() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public static function set($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    public static function get($key) {
        return $_SESSION[$key] ?? null;
    }
    
    public static function delete($key) {
        unset($_SESSION[$key]);
    }
    
    public static function destroy() {
        session_destroy();
    }
    
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public static function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
    }
    
    public static function getUser() {
        if (self::isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'full_name' => $_SESSION['full_name'],
                'role' => $_SESSION['role']
            ];
        }
        return null;
    }
}

// Initialize session
Session::start();

?>