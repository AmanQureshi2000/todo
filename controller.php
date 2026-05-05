<?php
require_once 'view.php';
require_once 'model.php';

session_start();

class TodoController {
    private $model;
    private $view;
    
    public function __construct($db) {
        $this->model = new TodoModel($db);
        $this->view = new TodoView();
    }
    
    public function handleRequest($action) {
        try {
            // Check for session token in cookie
            if (isset($_COOKIE['session_token'])) {
                $user = $this->model->validateSession($_COOKIE['session_token']);
                if ($user) {
                    $_SESSION['user'] = $user;
                    $_SESSION['user_id'] = $user['id'];
                }
            }
            
            // Handle AJAX requests separately for better performance
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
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
                case 'get_stats':
                    $this->handleGetStats();
                    break;
                default:
                    $this->handleDefault();
                    break;
            }
        } catch (Exception $e) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
            $this->view->renderMessage($e->getMessage(), 'error');
        }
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
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        exit;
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
    
    private function ajaxToggleTodo() {
        $this->requireLogin();
        
        if (isset($_POST['id'])) {
            $result = $this->model->toggleComplete($_POST['id'], $_SESSION['user_id']);
            echo json_encode(['success' => true, 'completed' => $result['is_completed']]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
    
    private function ajaxAddTodo() {
        $this->requireLogin();
        
        $userId = $_SESSION['user_id'];
        $task = trim($_POST['task']);
        $description = trim($_POST['description'] ?? '');
        $dueDate = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
        $priority = $_POST['priority'] ?? 1;
        $categoryId = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
        
        $todoId = $this->model->addTodo($userId, $task, $description, $dueDate, $priority, $categoryId);
        
        if ($todoId) {
            $newTodo = $this->model->getTodoById($todoId, $userId);
            echo json_encode(['success' => true, 'todo' => $newTodo]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add task']);
        }
    }
    
    private function ajaxDeleteTodo() {
        $this->requireLogin();
        
        if (isset($_POST['id'])) {
            $result = $this->model->deleteTodo($_POST['id'], $_SESSION['user_id']);
            echo json_encode(['success' => $result]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
    
    private function ajaxUpdateTodo() {
        $this->requireLogin();
        
        if (isset($_POST['todo_id'])) {
            $updates = [];
            $allowedFields = ['task', 'description', 'due_date', 'priority', 'category_id', 'is_completed'];
            
            foreach ($allowedFields as $field) {
                if (isset($_POST[$field])) {
                    $updates[$field] = $_POST[$field];
                }
            }
            
            $result = $this->model->updateTodo($_POST['todo_id'], $_SESSION['user_id'], $updates);
            
            if ($result) {
                $updatedTodo = $this->model->getTodoById($_POST['todo_id'], $_SESSION['user_id']);
                echo json_encode(['success' => true, 'todo' => $updatedTodo]);
            } else {
                echo json_encode(['success' => false]);
            }
        }
    }
    
    private function ajaxGetStats() {
        $this->requireLogin();
        
        $stats = $this->model->getUserStats($_SESSION['user_id']);
        echo json_encode([
            'success' => true,
            'stats' => [
                'total' => $stats['tasks']['total'],
                'completed' => $stats['tasks']['completed'],
                'pending' => $stats['tasks']['pending'],
                'high_priority' => isset($stats['by_priority'][1]) ? $stats['by_priority'][1] : 0
            ]
        ]);
    }
    
    private function getFilters() {
        return [
            'completed' => $_GET['completed'] ?? 'all',
            'priority' => isset($_GET['priority']) ? (int)$_GET['priority'] : 0,
            'category' => isset($_GET['category']) ? (int)$_GET['category'] : 0,
            'order_by' => $_GET['order_by'] ?? 'priority ASC, created_at DESC'
        ];
    }
    
    private function handleRegister() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username']);
            $password = $_POST['password'];
            $email = !empty($_POST['email']) ? trim($_POST['email']) : null;
            
            $userId = $this->model->registerUser($username, $password, $email);
            
            if ($userId) {
                $_SESSION['success_message'] = "Registration successful! Please login.";
                header('Location: index.php?action=login');
                exit;
            } else {
                throw new Exception("Registration failed. Username may already exist.");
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
                $_SESSION['user'] = $result['user'];
                $_SESSION['user_id'] = $result['user']['id'];
                
                // Set session cookie
                setcookie('session_token', $result['session_token'], time() + (86400 * 7), "/", "", false, true);
                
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
    
    private function handleGetStats() {
        $this->requireLogin();
        
        $stats = $this->model->getUserStats($_SESSION['user_id']);
        echo json_encode([
            'success' => true,
            'stats' => [
                'total' => $stats['tasks']['total'],
                'completed' => $stats['tasks']['completed'],
                'pending' => $stats['tasks']['pending'],
                'high_priority' => isset($stats['by_priority'][1]) ? $stats['by_priority'][1] : 0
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
            $priority = $_POST['priority'] ?? 1;
            $categoryId = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
            
            $this->model->addTodo($userId, $task, $description, $dueDate, $priority, $categoryId);
            $_SESSION['success_message'] = "Task added successfully!";
        }
        
        header('Location: index.php?action=dashboard');
        exit;
    }
    
    private function handleToggleTodo() {
        $this->requireLogin();
        
        if (isset($_GET['id'])) {
            $result = $this->model->toggleComplete($_GET['id'], $_SESSION['user_id']);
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
                    $updates[$field] = $_POST[$field];
                }
            }
            
            if (isset($_POST['is_completed'])) {
                $updates['is_completed'] = $_POST['is_completed'] === 'true';
            }
            
            $this->model->updateTodo($_POST['todo_id'], $_SESSION['user_id'], $updates);
            $_SESSION['success_message'] = "Task updated successfully!";
        }
        
        header('Location: index.php?action=dashboard');
        exit;
    }
    
    private function handleDeleteTodo() {
        $this->requireLogin();
        
        if (isset($_GET['id'])) {
            $this->model->deleteTodo($_GET['id'], $_SESSION['user_id']);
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
            $this->model->addCategory($_SESSION['user_id'], $name, $color);
            $_SESSION['success_message'] = "Category added successfully!";
            header('Location: index.php?action=categories');
            exit;
        }
        
        if (isset($_GET['delete'])) {
            $this->model->deleteCategory($_GET['delete'], $_SESSION['user_id']);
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
            setcookie('session_token', '', time() - 3600, "/");
        }
        
        $_SESSION = [];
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