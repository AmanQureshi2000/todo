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
    
    // Performance optimizations
    ini_set('opcache.enable', 1);
    ini_set('opcache.memory_consumption', 128);
    ini_set('opcache.max_accelerated_files', 4000);
    
    // Set caching headers for better performance
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    
    $controller = new TodoController($db);
    $action = $_GET['action'] ?? 'home';
    $controller->handleRequest($action);
    
} catch (Exception $e) {
    error_log($e->getMessage());
    die("An error occurred. Please try again later.");
}
?>