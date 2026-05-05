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
                    
                default:
                    $this->handleDefault();
                    break;
            }
        } catch (Exception $e) {
            $this->view->renderMessage($e->getMessage(), 'error');
        }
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
                setcookie('session_token', $result['session_token'], time() + (86400 * 7), "/");
                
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
        
        // Get filters
        $filters = [
            'completed' => $_GET['completed'] ?? 'all',
            'priority' => $_GET['priority'] ?? 0,
            'category' => $_GET['category'] ?? 0,
            'order_by' => $_GET['order_by'] ?? 'priority DESC, created_at DESC'
        ];
        
        $todos = $this->model->getTodos($userId, $filters);
        $stats = $this->model->getUserStats($userId);
        $categories = $this->model->getCategories($userId);
        
        $this->view->renderDashboard($todos, $stats, $categories, $filters);
    }
    
    private function handleAddTodo() {
        $this->requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userId = $_SESSION['user_id'];
            $task = $_POST['task'];
            $description = $_POST['description'] ?? '';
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
            echo json_encode(['success' => true, 'completed' => $result['is_completed']]);
            exit;
        }
        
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
            $name = $_POST['name'];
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