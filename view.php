<?php

class TodoView {
    
    private function pageStart($title) {
        echo "
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>$title - Todo App</title>
            <style>
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    min-height: 100vh;
                    padding: 20px;
                }
                
                .container {
                    max-width: 1200px;
                    margin: 0 auto;
                }
                
                .card {
                    background: white;
                    border-radius: 10px;
                    padding: 30px;
                    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
                    margin-bottom: 20px;
                }
                
                .header {
                    text-align: center;
                    margin-bottom: 30px;
                }
                
                h1 {
                    color: #333;
                    margin-bottom: 10px;
                }
                
                h2 {
                    color: #555;
                    margin-bottom: 20px;
                }
                
                .form-group {
                    margin-bottom: 15px;
                }
                
                label {
                    display: block;
                    margin-bottom: 5px;
                    color: #555;
                    font-weight: 500;
                }
                
                input[type='text'],
                input[type='password'],
                input[type='email'],
                input[type='date'],
                textarea,
                select {
                    width: 100%;
                    padding: 10px;
                    border: 2px solid #e0e0e0;
                    border-radius: 5px;
                    font-size: 16px;
                    transition: border-color 0.3s;
                }
                
                input:focus,
                textarea:focus,
                select:focus {
                    outline: none;
                    border-color: #667eea;
                }
                
                textarea {
                    resize: vertical;
                    min-height: 80px;
                }
                
                button {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    padding: 12px 24px;
                    border: none;
                    border-radius: 5px;
                    font-size: 16px;
                    cursor: pointer;
                    transition: transform 0.2s, box-shadow 0.2s;
                }
                
                button:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
                }
                
                .todo-list {
                    list-style: none;
                }
                
                .todo-item {
                    background: #f8f9fa;
                    border-radius: 8px;
                    padding: 15px;
                    margin-bottom: 10px;
                    transition: all 0.3s;
                    border-left: 4px solid #667eea;
                }
                
                .todo-item:hover {
                    transform: translateX(5px);
                    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                }
                
                .todo-content {
                    display: flex;
                    justify-content: space-between;
                    align-items: start;
                    gap: 15px;
                }
                
                .todo-info {
                    flex: 1;
                }
                
                .todo-task {
                    font-size: 16px;
                    font-weight: 500;
                    margin-bottom: 5px;
                }
                
                .todo-completed .todo-task {
                    text-decoration: line-through;
                    color: #999;
                }
                
                .todo-description {
                    font-size: 14px;
                    color: #666;
                    margin-top: 5px;
                }
                
                .todo-meta {
                    font-size: 12px;
                    color: #999;
                    margin-top: 10px;
                    display: flex;
                    gap: 15px;
                    flex-wrap: wrap;
                }
                
                .priority {
                    display: inline-block;
                    padding: 2px 8px;
                    border-radius: 3px;
                    font-size: 11px;
                    font-weight: bold;
                }
                
                .priority-high { background: #fee; color: #c00; }
                .priority-medium { background: #fef; color: #f90; }
                .priority-low { background: #efe; color: #090; }
                
                .due-date {
                    display: inline-block;
                    padding: 2px 8px;
                    border-radius: 3px;
                    background: #e3f2fd;
                    color: #1976d2;
                }
                
                .due-date.overdue {
                    background: #fee;
                    color: #c00;
                }
                
                .category {
                    display: inline-block;
                    padding: 2px 8px;
                    border-radius: 3px;
                    font-size: 11px;
                }
                
                .todo-actions {
                    display: flex;
                    gap: 10px;
                }
                
                .btn-icon {
                    background: none;
                    padding: 5px 10px;
                    font-size: 14px;
                }
                
                .btn-icon:hover {
                    transform: none;
                }
                
                .btn-delete { background: #dc3545; }
                .btn-edit { background: #ffc107; color: #333; }
                .btn-toggle { background: #28a745; }
                
                .alert {
                    padding: 12px 20px;
                    border-radius: 5px;
                    margin-bottom: 20px;
                }
                
                .alert-success {
                    background: #d4edda;
                    color: #155724;
                    border: 1px solid #c3e6cb;
                }
                
                .alert-error {
                    background: #f8d7da;
                    color: #721c24;
                    border: 1px solid #f5c6cb;
                }
                
                .filter-bar {
                    display: flex;
                    gap: 10px;
                    margin-bottom: 20px;
                    flex-wrap: wrap;
                }
                
                .filter-btn {
                    background: #f0f0f0;
                    color: #333;
                    padding: 8px 16px;
                }
                
                .filter-btn.active {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                }
                
                .stats-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 20px;
                    margin-bottom: 30px;
                }
                
                .stat-card {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    padding: 20px;
                    border-radius: 10px;
                    text-align: center;
                }
                
                .stat-number {
                    font-size: 36px;
                    font-weight: bold;
                    margin-bottom: 10px;
                }
                
                .stat-label {
                    font-size: 14px;
                    opacity: 0.9;
                }
                
                .modal {
                    display: none;
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0,0,0,0.5);
                    z-index: 1000;
                }
                
                .modal-content {
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    background: white;
                    padding: 30px;
                    border-radius: 10px;
                    max-width: 500px;
                    width: 90%;
                }
                
                @media (max-width: 768px) {
                    .todo-content {
                        flex-direction: column;
                    }
                    
                    .todo-actions {
                        width: 100%;
                        justify-content: flex-end;
                    }
                    
                    .filter-bar {
                        flex-direction: column;
                    }
                }
            </style>
        </head>
        <body>
            <div class='container'>
        ";
    }
    
    private function pageEnd() {
        echo "
            </div>
        </body>
        </html>
        ";
    }
    
    private function showMessages() {
        if (isset($_SESSION['success_message'])) {
            echo "<div class='alert alert-success'>" . htmlspecialchars($_SESSION['success_message']) . "</div>";
            unset($_SESSION['success_message']);
        }
        
        if (isset($_SESSION['error_message'])) {
            echo "<div class='alert alert-error'>" . htmlspecialchars($_SESSION['error_message']) . "</div>";
            unset($_SESSION['error_message']);
        }
    }
    
    public function renderRegister() {
        $this->pageStart('Register');
        $this->showMessages();
        
        echo "
        <div class='card'>
            <div class='header'>
                <h1>Create Account</h1>
                <p>Join us to manage your tasks efficiently</p>
            </div>
            
            <form method='POST'>
                <div class='form-group'>
                    <label>Username *</label>
                    <input type='text' name='username' required minlength='3' maxlength='50'>
                </div>
                
                <div class='form-group'>
                    <label>Email</label>
                    <input type='email' name='email'>
                </div>
                
                <div class='form-group'>
                    <label>Password *</label>
                    <input type='password' name='password' required minlength='6'>
                </div>
                
                <button type='submit'>Register</button>
            </form>
            
            <div style='margin-top: 20px; text-align: center;'>
                <a href='index.php?action=login' style='color: #667eea;'>Already have an account? Login</a>
            </div>
        </div>
        ";
        
        $this->pageEnd();
    }
    
    public function renderLogin() {
        $this->pageStart('Login');
        $this->showMessages();
        
        echo "
        <div class='card'>
            <div class='header'>
                <h1>Welcome Back</h1>
                <p>Login to manage your tasks</p>
            </div>
            
            <form method='POST'>
                <div class='form-group'>
                    <label>Username</label>
                    <input type='text' name='username' required>
                </div>
                
                <div class='form-group'>
                    <label>Password</label>
                    <input type='password' name='password' required>
                </div>
                
                <button type='submit'>Login</button>
            </form>
            
            <div style='margin-top: 20px; text-align: center;'>
                <a href='index.php?action=register' style='color: #667eea;'>Don't have an account? Register</a>
            </div>
        </div>
        ";
        
        $this->pageEnd();
    }
    
    public function renderDashboard($todos, $stats, $categories, $filters) {
        $this->pageStart('Dashboard');
        $this->showMessages();
        
        // Statistics
        echo "
        <div class='stats-grid'>
            <div class='stat-card'>
                <div class='stat-number'>{$stats['tasks']['total']}</div>
                <div class='stat-label'>Total Tasks</div>
            </div>
            <div class='stat-card'>
                <div class='stat-number'>{$stats['tasks']['completed']}</div>
                <div class='stat-label'>Completed</div>
            </div>
            <div class='stat-card'>
                <div class='stat-number'>{$stats['tasks']['pending']}</div>
                <div class='stat-label'>Pending</div>
            </div>
            <div class='stat-card'>
                <div class='stat-number'>" . (isset($stats['by_priority'][1]) ? $stats['by_priority'][1] : 0) . "</div>
                <div class='stat-label'>High Priority</div>
            </div>
        </div>
        ";
        
        // Add Task Form
        echo "
        <div class='card'>
            <h2>Add New Task</h2>
            <form method='POST' action='index.php?action=add_todo'>
                <div class='form-group'>
                    <input type='text' name='task' placeholder='Task title' required>
                </div>
                
                <div class='form-group'>
                    <textarea name='description' placeholder='Description (optional)'></textarea>
                </div>
                
                <div class='form-group'>
                    <select name='priority'>
                        <option value='1'>High Priority</option>
                        <option value='2' selected>Medium Priority</option>
                        <option value='3'>Low Priority</option>
                    </select>
                </div>
                
                <div class='form-group'>
                    <input type='date' name='due_date'>
                </div>
                
                <div class='form-group'>
                    <select name='category_id'>
                        <option value=''>No Category</option>";
        
        foreach ($categories as $category) {
            echo "<option value='{$category['id']}'>{$category['name']}</option>";
        }
        
        echo "
                    </select>
                </div>
                
                <button type='submit'>Add Task</button>
            </form>
        </div>
        ";
        
        // Filters
        echo "
        <div class='card'>
            <h2>My Tasks</h2>
            <div class='filter-bar'>
                <a href='?action=dashboard&completed=all' class='filter-btn " . ($filters['completed'] === 'all' ? 'active' : '') . "'>All</a>
                <a href='?action=dashboard&completed=pending' class='filter-btn " . ($filters['completed'] === 'pending' ? 'active' : '') . "'>Pending</a>
                <a href='?action=dashboard&completed=completed' class='filter-btn " . ($filters['completed'] === 'completed' ? 'active' : '') . "'>Completed</a>
                
                <select onchange='location.href=\"?action=dashboard&priority=\"+this.value+\"&completed={$filters['completed']}\"'>
                    <option value='0'>All Priorities</option>
                    <option value='1' " . ($filters['priority'] == 1 ? 'selected' : '') . ">High</option>
                    <option value='2' " . ($filters['priority'] == 2 ? 'selected' : '') . ">Medium</option>
                    <option value='3' " . ($filters['priority'] == 3 ? 'selected' : '') . ">Low</option>
                </select>
            </div>
            
            <ul class='todo-list'>
        ";
        
        if (pg_num_rows($todos) > 0) {
            while ($todo = pg_fetch_assoc($todos)) {
                $priorityClass = $todo['priority'] == 1 ? 'priority-high' : ($todo['priority'] == 2 ? 'priority-medium' : 'priority-low');
                $priorityText = $todo['priority'] == 1 ? 'High' : ($todo['priority'] == 2 ? 'Medium' : 'Low');
                
                $isOverdue = $todo['due_date'] && !$todo['is_completed'] && strtotime($todo['due_date']) < time();
                $dueClass = $isOverdue ? 'due-date overdue' : 'due-date';
                
                echo "
                <li class='todo-item " . ($todo['is_completed'] == 't' ? 'todo-completed' : '') . "' data-id='{$todo['id']}'>
                    <div class='todo-content'>
                        <div class='todo-info'>
                            <div class='todo-task'>{$todo['task']}</div>
                            <div class='todo-description'>" . htmlspecialchars($todo['description'] ?? '') . "</div>
                            <div class='todo-meta'>
                                <span class='priority $priorityClass'>$priorityText Priority</span>
                                " . ($todo['due_date'] ? "<span class='$dueClass'>📅 " . date('M d, Y', strtotime($todo['due_date'])) . "</span>" : "") . "
                                " . (isset($todo['category_id']) ? "<span class='category'>📁 Category</span>" : "") . "
                            </div>
                        </div>
                        <div class='todo-actions'>
                            <button class='btn-icon btn-toggle' onclick='toggleTodo({$todo['id']})'>✓</button>
                            <button class='btn-icon btn-edit' onclick='editTodo({$todo['id']})'>✎</button>
                            <button class='btn-icon btn-delete' onclick='deleteTodo({$todo['id']})'>🗑</button>
                        </div>
                    </div>
                </li>
                ";
            }
        } else {
            echo "<p style='text-align: center; padding: 40px;'>No tasks found. Create your first task above!</p>";
        }
        
        echo "
            </ul>
            
            <div style='margin-top: 20px; text-align: center;'>
                <a href='index.php?action=categories' style='color: #667eea; margin-right: 15px;'>Manage Categories</a>
                <a href='index.php?action=stats' style='color: #667eea; margin-right: 15px;'>View Statistics</a>
                <a href='index.php?action=logout' style='color: #dc3545;'>Logout</a>
            </div>
        </div>
        ";
        
        // Edit Modal
        echo "
        <div id='editModal' class='modal'>
            <div class='modal-content'>
                <h2>Edit Task</h2>
                <form id='editForm' method='POST' action='index.php?action=update_todo'>
                    <input type='hidden' name='todo_id' id='edit_todo_id'>
                    
                    <div class='form-group'>
                        <input type='text' name='task' id='edit_task' required>
                    </div>
                    
                    <div class='form-group'>
                        <textarea name='description' id='edit_description'></textarea>
                    </div>
                    
                    <div class='form-group'>
                        <select name='priority' id='edit_priority'>
                            <option value='1'>High Priority</option>
                            <option value='2'>Medium Priority</option>
                            <option value='3'>Low Priority</option>
                        </select>
                    </div>
                    
                    <div class='form-group'>
                        <input type='date' name='due_date' id='edit_due_date'>
                    </div>
                    
                    <div class='form-group'>
                        <select name='category_id' id='edit_category'>
                            <option value=''>No Category</option>";
        
        foreach ($categories as $category) {
            echo "<option value='{$category['id']}'>{$category['name']}</option>";
        }
        
        echo "
                        </select>
                    </div>
                    
                    <button type='submit'>Update Task</button>
                    <button type='button' onclick='closeModal()' style='background: #6c757d;'>Cancel</button>
                </form>
            </div>
        </div>
        ";
        
        $this->addJavaScript();
        $this->pageEnd();
    }
    
    public function renderCategories($categories) {
        $this->pageStart('Manage Categories');
        $this->showMessages();
        
        echo "
        <div class='card'>
            <h2>Manage Categories</h2>
            
            <form method='POST'>
                <div class='form-group'>
                    <input type='text' name='name' placeholder='Category name' required>
                </div>
                
                <div class='form-group'>
                    <input type='color' name='color' value='#3498db'>
                </div>
                
                <button type='submit'>Add Category</button>
            </form>
            
            <ul class='todo-list' style='margin-top: 20px;'>
        ";
        
        foreach ($categories as $category) {
            echo "
            <li class='todo-item'>
                <div class='todo-content'>
                    <div class='todo-info'>
                        <div class='todo-task' style='color: {$category['color']};'>{$category['name']}</div>
                    </div>
                    <div class='todo-actions'>
                        <a href='?action=categories&delete={$category['id']}' class='btn-icon btn-delete' style='text-decoration: none; color: white;' onclick='return confirm(\"Delete this category?\")'>Delete</a>
                    </div>
                </div>
            </li>
            ";
        }
        
        if (empty($categories)) {
            echo "<p style='text-align: center; padding: 20px;'>No categories yet. Create your first category!</p>";
        }
        
        echo "
            </ul>
            
            <div style='margin-top: 20px; text-align: center;'>
                <a href='index.php?action=dashboard'>Back to Dashboard</a>
            </div>
        </div>
        ";
        
        $this->pageEnd();
    }
    
    public function renderStats($stats) {
        $this->pageStart('Statistics');
        
        echo "
        <div class='card'>
            <h2>Your Statistics</h2>
            
            <div class='stats-grid'>
                <div class='stat-card'>
                    <div class='stat-number'>{$stats['tasks']['total']}</div>
                    <div class='stat-label'>Total Tasks Created</div>
                </div>
                <div class='stat-card'>
                    <div class='stat-number'>{$stats['tasks']['completed']}</div>
                    <div class='stat-label'>Tasks Completed</div>
                </div>
                <div class='stat-card'>
                    <div class='stat-number'>{$stats['tasks']['pending']}</div>
                    <div class='stat-label'>Tasks Pending</div>
                </div>
                <div class='stat-card'>
                    <div class='stat-number'>" . ($stats['tasks']['total'] > 0 ? round(($stats['tasks']['completed'] / $stats['tasks']['total']) * 100) : 0) . "%</div>
                    <div class='stat-label'>Completion Rate</div>
                </div>
            </div>
            
            <h3>Tasks by Priority</h3>
            <ul class='todo-list'>
                <li class='todo-item'>
                    <strong>High Priority:</strong> " . (isset($stats['by_priority'][1]) ? $stats['by_priority'][1] : 0) . " tasks
                </li>
                <li class='todo-item'>
                    <strong>Medium Priority:</strong> " . (isset($stats['by_priority'][2]) ? $stats['by_priority'][2] : 0) . " tasks
                </li>
                <li class='todo-item'>
                    <strong>Low Priority:</strong> " . (isset($stats['by_priority'][3]) ? $stats['by_priority'][3] : 0) . " tasks
                </li>
            </ul>
            
            <div style='margin-top: 20px; text-align: center;'>
                <a href='index.php?action=dashboard'>Back to Dashboard</a>
            </div>
        </div>
        ";
        
        $this->pageEnd();
    }
    
    public function renderMessage($message, $type = 'error') {
        $this->pageStart('Message');
        
        echo "
        <div class='card'>
            <div class='alert alert-$type'>
                <h3>$message</h3>
            </div>
            <a href='javascript:history.back()' style='color: #667eea;'>Go Back</a>
        </div>
        ";
        
        $this->pageEnd();
    }
    
    private function addJavaScript() {
        echo "
        <script>
        function toggleTodo(id) {
            fetch('index.php?action=toggle_todo&id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                });
        }
        
        function deleteTodo(id) {
            if (confirm('Are you sure you want to delete this task?')) {
                window.location.href = 'index.php?action=delete_todo&id=' + id;
            }
        }
        
        function editTodo(id) {
            // Fetch todo details and populate modal
            // For simplicity, we'll redirect to an edit page or implement AJAX
            // This is a simplified version
            const todoItem = document.querySelector(`li[data-id='\${id}']`);
            const taskText = todoItem.querySelector('.todo-task').textContent;
            document.getElementById('edit_todo_id').value = id;
            document.getElementById('edit_task').value = taskText;
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
        </script>
        ";
    }
}
?>