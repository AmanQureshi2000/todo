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
        
        // Check if username exists
        $checkQuery = "SELECT id FROM users WHERE username = $1";
        $checkResult = pg_query_params($this->db, $checkQuery, [$username]);
        if (pg_num_rows($checkResult) > 0) {
            throw new Exception("Username already exists");
        }
        
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO users (username, password, email) VALUES ($1, $2, $3) RETURNING id";
        $result = pg_query_params($this->db, $query, [$username, $hashed, $email]);
        
        if ($result && pg_num_rows($result) > 0) {
            $row = pg_fetch_assoc($result);
            return (int)$row['id'];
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
    public function addTodo($userId, $task, $description = '', $dueDate = null, $priority = 2, $categoryId = null) {
        if (empty(trim($task))) {
            throw new Exception("Task cannot be empty");
        }
        
        if ($priority < 1 || $priority > 3) {
            $priority = 2;
        }
        
        $query = "INSERT INTO todos (user_id, task, description, due_date, priority, category_id) 
                 VALUES ($1, $2, $3, $4, $5, $6) RETURNING id";
        
        $result = pg_query_params($this->db, $query, [
            $userId, 
            trim($task), 
            trim($description), 
            $dueDate, 
            $priority, 
            $categoryId
        ]);
        
        if ($result && pg_num_rows($result) > 0) {
            $row = pg_fetch_assoc($result);
            return (int)$row['id'];
        }
        
        return false;
    }
    
    // Get paginated todos with better performance
    public function getTodosPaginated($userId, $filters = [], $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        $conditions = ["user_id = $1"];
        $params = [$userId];
        $paramIndex = 2;
        
        if (isset($filters['completed']) && $filters['completed'] !== 'all') {
            $conditions[] = "is_completed = $" . $paramIndex;
            $params[] = ($filters['completed'] === 'completed') ? true : false;
            $paramIndex++;
        }
        
        if (isset($filters['priority']) && $filters['priority'] > 0 && $filters['priority'] <= 3) {
            $conditions[] = "priority = $" . $paramIndex;
            $params[] = $filters['priority'];
            $paramIndex++;
        }
        
        if (isset($filters['category']) && $filters['category'] > 0) {
            $conditions[] = "category_id = $" . $paramIndex;
            $params[] = $filters['category'];
            $paramIndex++;
        }
        
        // Secure ORDER BY with whitelist - FIXED
        $allowedOrderBy = [
            'priority ASC, created_at DESC' => 'priority ASC, created_at DESC',
            'created_at DESC' => 'created_at DESC',
            'due_date ASC NULLS LAST' => 'due_date ASC NULLS LAST'
        ];
        
        $orderByKey = $filters['order_by'] ?? 'priority ASC, created_at DESC';
        $orderBy = isset($allowedOrderBy[$orderByKey]) ? $allowedOrderBy[$orderByKey] : $allowedOrderBy['priority ASC, created_at DESC'];
        
        // Use explicit column names instead of SELECT *
        $query = "SELECT id, task, description, is_completed, due_date, priority, category_id, 
                         created_at, completed_at 
                  FROM todos 
                  WHERE " . implode(" AND ", $conditions) . " 
                  ORDER BY " . pg_escape_string($this->db, $orderBy) . "
                  LIMIT $" . $paramIndex . " OFFSET $" . ($paramIndex + 1);
        
        $params[] = $limit;
        $params[] = $offset;
        
        $result = pg_query_params($this->db, $query, $params);
        
        if (!$result) {
            return [];
        }
        
        $todos = [];
        while ($row = pg_fetch_assoc($result)) {
            $todos[] = $row;
        }
        
        return $todos;
    }
    
    // Get total count for pagination
    public function getTodosCount($userId, $filters = []) {
        $conditions = ["user_id = $1"];
        $params = [$userId];
        $paramIndex = 2;
        
        if (isset($filters['completed']) && $filters['completed'] !== 'all') {
            $conditions[] = "is_completed = $" . $paramIndex;
            $params[] = ($filters['completed'] === 'completed') ? true : false;
            $paramIndex++;
        }
        
        if (isset($filters['priority']) && $filters['priority'] > 0 && $filters['priority'] <= 3) {
            $conditions[] = "priority = $" . $paramIndex;
            $params[] = $filters['priority'];
            $paramIndex++;
        }
        
        if (isset($filters['category']) && $filters['category'] > 0) {
            $conditions[] = "category_id = $" . $paramIndex;
            $params[] = $filters['category'];
            $paramIndex++;
        }
        
        $query = "SELECT COUNT(*) as total FROM todos WHERE " . implode(" AND ", $conditions);
        $result = pg_query_params($this->db, $query, $params);
        
        if (!$result) {
            return 0;
        }
        
        $row = pg_fetch_assoc($result);
        return (int)$row['total'];
    }
    
    // Get single todo by ID
    public function getTodoById($todoId, $userId) {
        $query = "SELECT id, task, description, is_completed, due_date, priority, category_id, 
                         created_at, completed_at 
                  FROM todos 
                  WHERE id = $1 AND user_id = $2";
        $result = pg_query_params($this->db, $query, [$todoId, $userId]);
        
        if ($result && ($row = pg_fetch_assoc($result))) {
            return $row;
        }
        
        return null;
    }
    
    public function updateTodo($todoId, $userId, $updates) {
        $allowedFields = ['task', 'description', 'is_completed', 'due_date', 'priority', 'category_id'];
        $setParts = [];
        $params = [];
        $paramIndex = 1;
        
        foreach ($updates as $field => $value) {
            if (in_array($field, $allowedFields)) {
                if ($field === 'is_completed') {
                    $setParts[] = "$field = $" . $paramIndex;
                    $params[] = $value ? true : false;
                    $paramIndex++;
                    $setParts[] = "completed_at = $" . $paramIndex;
                    $params[] = $value ? date('Y-m-d H:i:s') : null;
                } else {
                    $setParts[] = "$field = $" . $paramIndex;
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
        
        $result = pg_query_params($this->db, $query, $params);
        return $result !== false;
    }
    
    public function deleteTodo($todoId, $userId) {
        $query = "DELETE FROM todos WHERE id = $1 AND user_id = $2";
        $result = pg_query_params($this->db, $query, [$todoId, $userId]);
        return $result !== false;
    }
    
    public function toggleComplete($todoId, $userId) {
        // Fixed race condition by using proper conditional logic
        $query = "UPDATE todos 
                 SET is_completed = NOT is_completed, 
                     completed_at = CASE WHEN is_completed = false THEN CURRENT_TIMESTAMP ELSE NULL END 
                 WHERE id = $1 AND user_id = $2 
                 RETURNING is_completed";
        
        $result = pg_query_params($this->db, $query, [$todoId, $userId]);
        
        if ($result && ($row = pg_fetch_assoc($result))) {
            // Convert PostgreSQL boolean to PHP boolean
            $row['is_completed'] = $row['is_completed'] === 't' || $row['is_completed'] === true;
            return $row;
        }
        
        return null;
    }
    
    // Category management
    public function addCategory($userId, $name, $color = '#3498db') {
        if (empty(trim($name))) {
            throw new Exception("Category name cannot be empty");
        }
        
        $query = "INSERT INTO categories (user_id, name, color) VALUES ($1, $2, $3) RETURNING id";
        $result = pg_query_params($this->db, $query, [$userId, trim($name), $color]);
        
        if ($result && pg_num_rows($result) > 0) {
            $row = pg_fetch_assoc($result);
            return (int)$row['id'];
        }
        return false;
    }
    
    public function getCategories($userId) {
        $query = "SELECT id, name, color FROM categories WHERE user_id = $1 ORDER BY name";
        $result = pg_query_params($this->db, $query, [$userId]);
        
        if (!$result) {
            return [];
        }
        
        $categories = [];
        while ($row = pg_fetch_assoc($result)) {
            $categories[] = $row;
        }
        return $categories;
    }
    
    public function deleteCategory($categoryId, $userId) {
        // First, set category_id to NULL for todos using this category
        $updateQuery = "UPDATE todos SET category_id = NULL WHERE category_id = $1 AND user_id = $2";
        pg_query_params($this->db, $updateQuery, [$categoryId, $userId]);
        
        // Then delete the category
        $query = "DELETE FROM categories WHERE id = $1 AND user_id = $2";
        $result = pg_query_params($this->db, $query, [$categoryId, $userId]);
        return $result !== false;
    }
    
    // Statistics with caching
    public function getUserStats($userId) {
        $stats = [];
        
        // Optimized single query for basic stats - FIXED boolean handling
        $query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN is_completed = true THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN is_completed = false THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN priority = 1 AND is_completed = false THEN 1 ELSE 0 END) as high_priority
                  FROM todos WHERE user_id = $1";
        $result = pg_query_params($this->db, $query, [$userId]);
        
        if (!$result) {
            return ['tasks' => ['total' => 0, 'completed' => 0, 'pending' => 0], 'by_priority' => []];
        }
        
        $stats['tasks'] = pg_fetch_assoc($result);
        
        // Ensure numeric values
        $stats['tasks']['total'] = (int)$stats['tasks']['total'];
        $stats['tasks']['completed'] = (int)$stats['tasks']['completed'];
        $stats['tasks']['pending'] = (int)$stats['tasks']['pending'];
        
        // Priority distribution
        $query = "SELECT priority, COUNT(*) as count FROM todos WHERE user_id = $1 GROUP BY priority";
        $result = pg_query_params($this->db, $query, [$userId]);
        $stats['by_priority'] = [];
        
        if ($result) {
            while ($row = pg_fetch_assoc($result)) {
                $stats['by_priority'][(int)$row['priority']] = (int)$row['count'];
            }
        }
        
        return $stats;
    }
}
?>