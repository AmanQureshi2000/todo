<?php

class TodoModel {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    // User management
    public function registerUser($username, $password, $email = null) {
        // Validate input
        if (strlen($username) < 3 || strlen($username) > 50) {
            throw new Exception("Username must be between 3 and 50 characters");
        }
        
        if (strlen($password) < 6) {
            throw new Exception("Password must be at least 6 characters");
        }
        
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }
        
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO users (username, password, email) VALUES ($1, $2, $3) RETURNING id";
        $result = pg_query_params($this->db, $query, [$username, $hashed, $email]);
        
        if ($result && pg_num_rows($result) > 0) {
            return pg_fetch_assoc($result)['id'];
        }
        
        return false;
    }
    
    public function loginUser($username, $password, $ip = null, $userAgent = null) {
        $query = "SELECT * FROM users WHERE username = $1 AND is_active = TRUE";
        $result = pg_query_params($this->db, $query, [$username]);
        
        if ($row = pg_fetch_assoc($result)) {
            if (password_verify($password, $row['password'])) {
                // Update last login
                pg_query_params($this->db, "UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = $1", [$row['id']]);
                
                // Create session token
                $sessionToken = bin2hex(random_bytes(32));
                $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
                
                $sessionQuery = "INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at) 
                                VALUES ($1, $2, $3, $4, $5)";
                pg_query_params($this->db, $sessionQuery, [$row['id'], $sessionToken, $ip, $userAgent, $expiresAt]);
                
                return ['user' => $row, 'session_token' => $sessionToken];
            }
        }
        
        return false;
    }
    
    public function validateSession($sessionToken) {
        $query = "SELECT * FROM user_sessions WHERE session_token = $1 AND expires_at > CURRENT_TIMESTAMP";
        $result = pg_query_params($this->db, $query, [$sessionToken]);
        
        if ($row = pg_fetch_assoc($result)) {
            $userQuery = "SELECT * FROM users WHERE id = $1 AND is_active = TRUE";
            $userResult = pg_query_params($this->db, $userQuery, [$row['user_id']]);
            return pg_fetch_assoc($userResult);
        }
        
        return false;
    }
    
    public function logoutSession($sessionToken) {
        $query = "DELETE FROM user_sessions WHERE session_token = $1";
        return pg_query_params($this->db, $query, [$sessionToken]);
    }
    
    // Todo management
    public function addTodo($userId, $task, $description = '', $dueDate = null, $priority = 1, $categoryId = null) {
        if (empty(trim($task))) {
            throw new Exception("Task cannot be empty");
        }
        
        $query = "INSERT INTO todos (user_id, task, description, due_date, priority, category_id) 
                 VALUES ($1, $2, $3, $4, $5, $6)";
        
        return pg_query_params($this->db, $query, [
            $userId, 
            trim($task), 
            trim($description), 
            $dueDate, 
            $priority, 
            $categoryId
        ]);
    }
    
    public function getTodos($userId, $filters = []) {
        $conditions = ["user_id = $1"];
        $params = [$userId];
        $paramIndex = 2;
        
        if (isset($filters['completed']) && $filters['completed'] !== 'all') {
            $conditions[] = "is_completed = $" . $paramIndex;
            $params[] = ($filters['completed'] === 'completed') ? 't' : 'f';
            $paramIndex++;
        }
        
        if (isset($filters['priority']) && $filters['priority'] > 0) {
            $conditions[] = "priority = $" . $paramIndex;
            $params[] = $filters['priority'];
            $paramIndex++;
        }
        
        if (isset($filters['category']) && $filters['category'] > 0) {
            $conditions[] = "category_id = $" . $paramIndex;
            $params[] = $filters['category'];
            $paramIndex++;
        }
        
        $orderBy = isset($filters['order_by']) ? $filters['order_by'] : 'priority DESC, created_at DESC';
        
        $query = "SELECT * FROM todos WHERE " . implode(" AND ", $conditions) . " ORDER BY $orderBy";
        
        return pg_query_params($this->db, $query, $params);
    }
    
    public function updateTodo($todoId, $userId, $updates) {
        $allowedFields = ['task', 'description', 'is_completed', 'due_date', 'priority', 'category_id'];
        $setParts = [];
        $params = [];
        $paramIndex = 1;
        
        foreach ($updates as $field => $value) {
            if (in_array($field, $allowedFields)) {
                $setParts[] = "$field = $" . $paramIndex;
                
                if ($field === 'is_completed' && $value) {
                    $params[] = $value;
                    $paramIndex++;
                    $setParts[] = "completed_at = $" . $paramIndex;
                    $params[] = $value ? 'CURRENT_TIMESTAMP' : null;
                } else {
                    $params[] = $value;
                }
                $paramIndex++;
            }
        }
        
        if (empty($setParts)) {
            return false;
        }
        
        $params[] = $todoId;
        $params[] = $userId;
        
        $query = "UPDATE todos SET " . implode(", ", $setParts) . " WHERE id = $" . $paramIndex . " AND user_id = $" . ($paramIndex + 1);
        $paramIndex += 2;
        
        return pg_query_params($this->db, $query, $params);
    }
    
    public function deleteTodo($todoId, $userId) {
        $query = "DELETE FROM todos WHERE id = $1 AND user_id = $2";
        return pg_query_params($this->db, $query, [$todoId, $userId]);
    }
    
    public function toggleComplete($todoId, $userId) {
        $query = "UPDATE todos 
                 SET is_completed = NOT is_completed, 
                     completed_at = CASE WHEN NOT is_completed THEN CURRENT_TIMESTAMP ELSE NULL END 
                 WHERE id = $1 AND user_id = $2 
                 RETURNING is_completed";
        
        $result = pg_query_params($this->db, $query, [$todoId, $userId]);
        return pg_fetch_assoc($result);
    }
    
    // Category management
    public function addCategory($userId, $name, $color = '#3498db') {
        $query = "INSERT INTO categories (user_id, name, color) VALUES ($1, $2, $3) RETURNING id";
        $result = pg_query_params($this->db, $query, [$userId, trim($name), $color]);
        
        if ($result && pg_num_rows($result) > 0) {
            return pg_fetch_assoc($result)['id'];
        }
        return false;
    }
    
    public function getCategories($userId) {
        $query = "SELECT * FROM categories WHERE user_id = $1 ORDER BY name";
        $result = pg_query_params($this->db, $query, [$userId]);
        
        $categories = [];
        while ($row = pg_fetch_assoc($result)) {
            $categories[] = $row;
        }
        return $categories;
    }
    
    public function deleteCategory($categoryId, $userId) {
        $query = "DELETE FROM categories WHERE id = $1 AND user_id = $2";
        return pg_query_params($this->db, $query, [$categoryId, $userId]);
    }
    
    // Statistics
    public function getUserStats($userId) {
        $stats = [];
        
        $query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN is_completed THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN is_completed = false THEN 1 ELSE 0 END) as pending
                  FROM todos WHERE user_id = $1";
        $result = pg_query_params($this->db, $query, [$userId]);
        $stats['tasks'] = pg_fetch_assoc($result);
        
        $query = "SELECT priority, COUNT(*) as count FROM todos WHERE user_id = $1 GROUP BY priority";
        $result = pg_query_params($this->db, $query, [$userId]);
        $stats['by_priority'] = [];
        while ($row = pg_fetch_assoc($result)) {
            $stats['by_priority'][$row['priority']] = $row['count'];
        }
        
        return $stats;
    }
}
?>