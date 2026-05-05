<?php
require_once 'view.php';
require_once 'model.php';

class TodoController {
    private $model;
    private $view;
    
    public function __construct($db) {
        $this->model = new TodoModel($db);
        $this->view = new TodoView();
    }
    
    public function handleRequest($action) {
        try {
            // Check for session token in cookie (moved from top)
            if (isset($_COOKIE['session_token']) && !isset($_SESSION['user'])) {
                $user = $this->model->validateSession($_COOKIE['session_token']);
                if ($user) {
                    session_regenerate_id(true);
                    $_SESSION['user'] = $user;
                    $_SESSION['user_id'] = $user['id'];
                }
            }
            
            // Validate CSRF for state-changing POST requests (except login/register)
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && 
                !in_array($action, ['login', 'register'])) {
                
                // Get CSRF token from POST or JSON
                $csrf_token = $_POST['csrf_token'] ?? null;
                
                // Check for JSON input
                if (!$csrf_token && $this->isJsonRequest()) {
                    $input = json_decode(file_get_contents('php://input'), true);
                    $csrf_token = $input['csrf_token'] ?? null;
                }
                
                if (!$csrf_token || $csrf_token !== ($_SESSION['csrf_token'] ?? null)) {
                    throw new Exception('Invalid security token');
                }
            }
            
            // Handle AJAX requests separately for better performance
            if ($this->isAjaxRequest()) {
                $this->handleAjaxRequest($action);
                return;
            }
            
            switch ($action) {
                case 'register':
                    $this->handleRegister();
                    break;
                case 'login':
                    $this->handleLogin();
                    break;
                case 'dashboard':
                    $this->handleDashboard();
                    break;
                case 'add_todo':
                    $this->handleAddTodo();
                    break;
                case 'toggle_todo':
                    $this->handleToggleTodo();
                    break;
                case 'update_todo':
                    $this->handleUpdateTodo();
                    break;
                case 'delete_todo':
                    $this->handleDeleteTodo();
                    break;
                case 'categories':
                    $this->handleCategories();
                    break;
                case 'stats':
                    $this->handleStats();
                    break;
                case 'logout':
                    $this->handleLogout();
                    break;
                case 'get_todos':
                    $this->handleGetTodos();
                    break;
                case 'get_todo':
                    $this->handleGetTodo();
                    break;
                case 'get_stats':
                    $this->handleGetStats();
                    break;
                default:
                    $this->handleDefault();
                    break;
            }
        } catch (Exception $e) {
            if ($this->isAjaxRequest()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
            $this->view->renderMessage($e->getMessage(), 'error');
        }
    }
    
    private function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }
    
    private function isJsonRequest() {
        return isset($_SERVER['CONTENT_TYPE']) && 
               strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false;
    }
    
    private function handleAjaxRequest($action) {
        header('Content-Type: application/json');
        
        switch ($action) {
            case 'get_todos':
                $this->ajaxGetTodos();
                break;
            case 'toggle_todo':
                $this->ajaxToggleTodo();
                break;
            case 'add_todo':
                $this->ajaxAddTodo();
                break;
            case 'delete_todo':
                $this->ajaxDeleteTodo();
                break;
            case 'update_todo':
                $this->ajaxUpdateTodo();
                break;
            case 'get_stats':
                $this->ajaxGetStats();
                break;
            case 'get_todo':
                $this->ajaxGetTodo();
                break;
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        exit;
    }
    
    private function validateCsrfAjax() {
        $csrf_token = $_POST['csrf_token'] ?? null;
        if ($this->isJsonRequest()) {
            $input = json_decode(file_get_contents('php://input'), true);
            $csrf_token = $input['csrf_token'] ?? null;
        }
        
        if (!$csrf_token || $csrf_token !== ($_SESSION['csrf_token'] ?? null)) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            exit;
        }
    }
    
    private function ajaxGetTodos() {
        $this->requireLogin();
        
        $userId = $_SESSION['user_id'];
        $filters = $this->getFilters();
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = 20;
        
        $result = $this->model->getTodosPaginated($userId, $filters, $page, $limit);
        $totalCount = $this->model->getTodosCount($userId, $filters);
        $totalPages = ceil($totalCount / $limit);
        
        echo json_encode([
            'success' => true, 
            'todos' => $result,
            'total_pages' => $totalPages,
            'current_page' => $page
        ]);
    }
    
    private function ajaxGetTodo() {
        $this->requireLogin();
        
        if (isset($_GET['id'])) {
            $todo = $this->model->getTodoById((int)$_GET['id'], $_SESSION['user_id']);
            if ($todo) {
                echo json_encode(['success' => true, 'todo' => $todo]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Todo not found']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'No ID provided']);
        }
    }
    
    private function ajaxToggleTodo() {
        $this->requireLogin();
        $this->validateCsrfAjax();
        
        if (isset($_POST['id'])) {
            $result = $this->model->toggleComplete((int)$_POST['id'], $_SESSION['user_id']);
            if ($result) {
                echo json_encode(['success' => true, 'completed' => $result['is_completed']]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to toggle task']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Missing todo ID']);
        }
    }
    
    private function ajaxAddTodo() {
        $this->requireLogin();
        $this->validateCsrfAjax();
        
        $userId = $_SESSION['user_id'];
        $task = trim($_POST['task'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $dueDate = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
        $priority = isset($_POST['priority']) ? (int)$_POST['priority'] : 2;
        $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        
        try {
            $todoId = $this->model->addTodo($userId, $task, $description, $dueDate, $priority, $categoryId);
            
            if ($todoId) {
                $newTodo = $this->model->getTodoById($todoId, $userId);
                echo json_encode(['success' => true, 'todo' => $newTodo]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add task']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    private function ajaxDeleteTodo() {
        $this->requireLogin();
        $this->validateCsrfAjax();
        
        if (isset($_POST['id'])) {
            $result = $this->model->deleteTodo((int)$_POST['id'], $_SESSION['user_id']);
            echo json_encode(['success' => $result]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Missing todo ID']);
        }
    }
    
    private function ajaxUpdateTodo() {
        $this->requireLogin();
        $this->validateCsrfAjax();
        
        if (isset($_POST['todo_id'])) {
            $updates = [];
            $allowedFields = ['task', 'description', 'due_date', 'priority', 'category_id', 'is_completed'];
            
            foreach ($allowedFields as $field) {
                if (isset($_POST[$field])) {
                    $value = $_POST[$field];
                    if ($field === 'priority') {
                        $value = (int)$value;
                    } elseif ($field === 'category_id' && !empty($value)) {
                        $value = (int)$value;
                    } elseif ($field === 'is_completed') {
                        $value = $value === 'true' || $value === '1' || $value === true;
                    }
                    $updates[$field] = $value;
                }
            }
            
            $result = $this->model->updateTodo((int)$_POST['todo_id'], $_SESSION['user_id'], $updates);
            
            if ($result) {
                $updatedTodo = $this->model->getTodoById((int)$_POST['todo_id'], $_SESSION['user_id']);
                echo json_encode(['success' => true, 'todo' => $updatedTodo]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update task']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Missing todo ID']);
        }
    }
    
    private function ajaxGetStats() {
        $this->requireLogin();
        
        $stats = $this->model->getUserStats($_SESSION['user_id']);
        echo json_encode([
            'success' => true,
            'stats' => [
                'total' => (int)$stats['tasks']['total'],
                'completed' => (int)$stats['tasks']['completed'],
                'pending' => (int)$stats['tasks']['pending'],
                'high_priority' => isset($stats['by_priority'][1]) ? (int)$stats['by_priority'][1] : 0
            ]
        ]);
    }
    
    private function getFilters() {
        $allowedCompleted = ['all', 'pending', 'completed'];
        $completed = $_GET['completed'] ?? 'all';
        if (!in_array($completed, $allowedCompleted)) {
            $completed = 'all';
        }
        
        $priority = isset($_GET['priority']) ? (int)$_GET['priority'] : 0;
        if ($priority < 0 || $priority > 3) {
            $priority = 0;
        }
        
        $category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
        
        $allowedOrderBy = ['priority ASC, created_at DESC', 'created_at DESC', 'due_date ASC NULLS LAST'];
        $order_by = $_GET['order_by'] ?? 'priority ASC, created_at DESC';
        if (!in_array($order_by, $allowedOrderBy)) {
            $order_by = 'priority ASC, created_at DESC';
        }
        
        return [
            'completed' => $completed,
            'priority' => $priority,
            'category' => $category,
            'order_by' => $order_by
        ];
    }
    
    private function handleRegister() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username']);
            $password = $_POST['password'];
            $email = !empty($_POST['email']) ? trim($_POST['email']) : null;
            
            try {
                $userId = $this->model->registerUser($username, $password, $email);
                
                if ($userId) {
                    $_SESSION['success_message'] = "Registration successful! Please login.";
                    header('Location: index.php?action=login');
                    exit;
                }
            } catch (Exception $e) {
                throw new Exception($e->getMessage());
            }
        }
        
        $this->view->renderRegister();
    }
    
    private function handleLogin() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username']);
            $password = $_POST['password'];
            
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            
            $result = $this->model->loginUser($username, $password, $ip, $userAgent);
            
            if ($result) {
                session_regenerate_id(true);
                $_SESSION['user'] = $result['user'];
                $_SESSION['user_id'] = $result['user']['id'];
                $_SESSION['login_time'] = time();
                
                // Set secure session cookie
                setcookie('session_token', $result['session_token'], [
                    'expires' => time() + (86400 * 7),
                    'path' => '/',
                    'domain' => '',
                    'secure' => true,
                    'httponly' => true,
                    'samesite' => 'Strict'
                ]);
                
                header('Location: index.php?action=dashboard');
                exit;
            } else {
                throw new Exception("Invalid login credentials");
            }
        }
        
        $this->view->renderLogin();
    }
    
    private function handleDashboard() {
        $this->requireLogin();
        
        $userId = $_SESSION['user_id'];
        $filters = $this->getFilters();
        
        // Get only stats and categories (not todos)
        $stats = $this->model->getUserStats($userId);
        $categories = $this->model->getCategories($userId);
        $totalCount = $this->model->getTodosCount($userId, $filters);
        
        $this->view->renderDashboard($stats, $categories, $filters, $totalCount);
    }
    
    private function handleGetTodos() {
        $this->requireLogin();
        
        $userId = $_SESSION['user_id'];
        $filters = $this->getFilters();
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = 20;
        
        $todos = $this->model->getTodosPaginated($userId, $filters, $page, $limit);
        $totalCount = $this->model->getTodosCount($userId, $filters);
        
        echo json_encode([
            'success' => true,
            'todos' => $todos,
            'total' => $totalCount,
            'page' => $page,
            'total_pages' => ceil($totalCount / $limit)
        ]);
        exit;
    }
    
    private function handleGetTodo() {
        $this->requireLogin();
        
        if (isset($_GET['id'])) {
            $todo = $this->model->getTodoById((int)$_GET['id'], $_SESSION['user_id']);
            echo json_encode(['success' => true, 'todo' => $todo]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No ID provided']);
        }
        exit;
    }
    
    private function handleGetStats() {
        $this->requireLogin();
        
        $stats = $this->model->getUserStats($_SESSION['user_id']);
        echo json_encode([
            'success' => true,
            'stats' => [
                'total' => (int)$stats['tasks']['total'],
                'completed' => (int)$stats['tasks']['completed'],
                'pending' => (int)$stats['tasks']['pending'],
                'high_priority' => isset($stats['by_priority'][1]) ? (int)$stats['by_priority'][1] : 0
            ]
        ]);
        exit;
    }
    
    private function handleAddTodo() {
        $this->requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userId = $_SESSION['user_id'];
            $task = trim($_POST['task']);
            $description = trim($_POST['description'] ?? '');
            $dueDate = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
            $priority = isset($_POST['priority']) ? (int)$_POST['priority'] : 2;
            $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
            
            $this->model->addTodo($userId, $task, $description, $dueDate, $priority, $categoryId);
            $_SESSION['success_message'] = "Task added successfully!";
        }
        
        header('Location: index.php?action=dashboard');
        exit;
    }
    
    private function handleToggleTodo() {
        $this->requireLogin();
        
        if (isset($_GET['id'])) {
            $result = $this->model->toggleComplete((int)$_GET['id'], $_SESSION['user_id']);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'completed' => $result['is_completed']]);
            exit;
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => false]);
        exit;
    }
    
    private function handleUpdateTodo() {
        $this->requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['todo_id'])) {
            $updates = [];
            $allowedFields = ['task', 'description', 'due_date', 'priority', 'category_id'];
            
            foreach ($allowedFields as $field) {
                if (isset($_POST[$field])) {
                    $value = $_POST[$field];
                    if ($field === 'priority') {
                        $value = (int)$value;
                    } elseif ($field === 'category_id' && !empty($value)) {
                        $value = (int)$value;
                    }
                    $updates[$field] = $value;
                }
            }
            
            if (isset($_POST['is_completed'])) {
                $updates['is_completed'] = $_POST['is_completed'] === 'true';
            }
            
            $this->model->updateTodo((int)$_POST['todo_id'], $_SESSION['user_id'], $updates);
            $_SESSION['success_message'] = "Task updated successfully!";
        }
        
        header('Location: index.php?action=dashboard');
        exit;
    }
    
    private function handleDeleteTodo() {
        $this->requireLogin();
        
        if (isset($_GET['id'])) {
            $this->model->deleteTodo((int)$_GET['id'], $_SESSION['user_id']);
            $_SESSION['success_message'] = "Task deleted successfully!";
        }
        
        header('Location: index.php?action=dashboard');
        exit;
    }
    
    private function handleCategories() {
        $this->requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name']);
            $color = $_POST['color'] ?? '#3498db';
            if (!empty($name)) {
                $this->model->addCategory($_SESSION['user_id'], $name, $color);
                $_SESSION['success_message'] = "Category added successfully!";
            }
            header('Location: index.php?action=categories');
            exit;
        }
        
        if (isset($_GET['delete'])) {
            $this->model->deleteCategory((int)$_GET['delete'], $_SESSION['user_id']);
            $_SESSION['success_message'] = "Category deleted successfully!";
            header('Location: index.php?action=categories');
            exit;
        }
        
        $categories = $this->model->getCategories($_SESSION['user_id']);
        $this->view->renderCategories($categories);
    }
    
    private function handleStats() {
        $this->requireLogin();
        
        $stats = $this->model->getUserStats($_SESSION['user_id']);
        $this->view->renderStats($stats);
    }
    
    private function handleLogout() {
        if (isset($_COOKIE['session_token'])) {
            $this->model->logoutSession($_COOKIE['session_token']);
            setcookie('session_token', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
        }
        
        $_SESSION = [];
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        session_destroy();
        header('Location: index.php?action=login');
        exit;
    }
    
    private function handleDefault() {
        if (isset($_SESSION['user'])) {
            header('Location: index.php?action=dashboard');
        } else {
            header('Location: index.php?action=login');
        }
        exit;
    }
    
    private function requireLogin() {
        if (!isset($_SESSION['user'])) {
            header('Location: index.php?action=login');
            exit;
        }
    }
}
?>