<?php
require_once 'controller.php';

try {
    $db = pg_connect(getenv('DATABASE_URL'));
    
    if (!$db) {
        throw new Exception("Database connection failed");
    }
    
    // Set timezone
    date_default_timezone_set('UTC');
    
    // Error handling
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    
    $controller = new TodoController($db);
    $action = $_GET['action'] ?? 'home';
    $controller->handleRequest($action);
    
} catch (Exception $e) {
    error_log($e->getMessage());
    die("An error occurred. Please try again later.");
}
?>

