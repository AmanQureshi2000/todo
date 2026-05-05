<?php

class TodoView {
    
    private function pageStart($title) {
        $csrfToken = $_SESSION['csrf_token'] ?? '';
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
                
                .notification {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 15px 20px;
                    border-radius: 5px;
                    color: white;
                    z-index: 9999;
                    animation: slideIn 0.3s ease-out;
                }
                
                .notification-success {
                    background: #28a745;
                }
                
                .notification-error {
                    background: #dc3545;
                }
                
                @keyframes slideIn {
                    from {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                    to {
                        transform: translateX(0);
                        opacity: 1;
                    }
                }
                
                .loading {
                    text-align: center;
                    padding: 40px;
                    color: #666;
                }
                
                .pagination {
                    display: flex;
                    justify-content: center;
                    gap: 10px;
                    margin-top: 20px;
                    flex-wrap: wrap;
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
            <input type='hidden' id='csrf_token' value='$csrfToken'>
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
    
    public function renderDashboard($stats, $categories, $filters, $totalCount = 0) {
        $this->pageStart('Dashboard');
        $this->showMessages();
        
        $limit = 20;
        $totalPages = ceil($totalCount / $limit);
        
        echo "
        <div id='dashboard-app'>
            <!-- Statistics Section -->
            <div class='stats-grid' id='stats-container'>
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
            
            <!-- Add Task Form -->
            <div class='card'>
                <h2>Add New Task</h2>
                <form id='addTaskForm' onsubmit='return false;'>
                    <div class='form-group'>
                        <input type='text' id='task_title' placeholder='Task title' required>
                    </div>
                    
                    <div class='form-group'>
                        <textarea id='task_description' placeholder='Description (optional)'></textarea>
                    </div>
                    
                    <div class='form-group'>
                        <select id='task_priority'>
                            <option value='1'>High Priority</option>
                            <option value='2' selected>Medium Priority</option>
                            <option value='3'>Low Priority</option>
                        </select>
                    </div>
                    
                    <div class='form-group'>
                        <input type='date' id='task_due_date'>
                    </div>
                    
                    <div class='form-group'>
                        <select id='task_category'>
                            <option value=''>No Category</option>";
        
        foreach ($categories as $category) {
            echo "<option value='" . (int)$category['id'] . "'>" . htmlspecialchars($category['name']) . "</option>";
        }
        
        echo "
                        </select>
                    </div>
                    
                    <button type='submit' onclick='addTask()'>Add Task</button>
                </form>
            </div>
            
            <!-- Filters -->
            <div class='card'>
                <h2>My Tasks</h2>
                <div class='filter-bar'>
                    <button class='filter-btn " . ($filters['completed'] === 'all' ? 'active' : '') . "' onclick='applyFilter(\"completed\", \"all\", event)'>All</button>
                    <button class='filter-btn " . ($filters['completed'] === 'pending' ? 'active' : '') . "' onclick='applyFilter(\"completed\", \"pending\", event)'>Pending</button>
                    <button class='filter-btn " . ($filters['completed'] === 'completed' ? 'active' : '') . "' onclick='applyFilter(\"completed\", \"completed\", event)'>Completed</button>
                    
                    <select id='priority_filter' onchange='applyFilter(\"priority\", this.value)'>
                        <option value='0'>All Priorities</option>
                        <option value='1' " . ($filters['priority'] == 1 ? 'selected' : '') . ">High</option>
                        <option value='2' " . ($filters['priority'] == 2 ? 'selected' : '') . ">Medium</option>
                        <option value='3' " . ($filters['priority'] == 3 ? 'selected' : '') . ">Low</option>
                    </select>
                    
                    <select id='sort_filter' onchange='applyFilter(\"order_by\", this.value)'>
                        <option value='priority ASC, created_at DESC'>Priority (High to Low)</option>
                        <option value='created_at DESC'>Newest First</option>
                        <option value='due_date ASC NULLS LAST'>Due Date (Earliest)</option>
                    </select>
                </div>
                
                <!-- Todo List Container -->
                <div id='todos-container'>
                    <div class='loading'>Loading tasks...</div>
                </div>
                
                <!-- Pagination -->
                <div id='pagination' class='pagination'></div>
                
                <div style='margin-top: 20px; text-align: center;'>
                    <a href='index.php?action=categories' style='color: #667eea; margin-right: 15px;'>Manage Categories</a>
                    <a href='index.php?action=stats' style='color: #667eea; margin-right: 15px;'>View Statistics</a>
                    <a href='index.php?action=logout' style='color: #dc3545;'>Logout</a>
                </div>
            </div>
        </div>
        
        <!-- Edit Modal -->
        <div id='editModal' class='modal'>
            <div class='modal-content'>
                <h2>Edit Task</h2>
                <form id='editForm' onsubmit='return false;'>
                    <input type='hidden' id='edit_todo_id'>
                    
                    <div class='form-group'>
                        <input type='text' id='edit_task' placeholder='Task title' required>
                    </div>
                    
                    <div class='form-group'>
                        <textarea id='edit_description' placeholder='Description'></textarea>
                    </div>
                    
                    <div class='form-group'>
                        <select id='edit_priority'>
                            <option value='1'>High Priority</option>
                            <option value='2'>Medium Priority</option>
                            <option value='3'>Low Priority</option>
                        </select>
                    </div>
                    
                    <div class='form-group'>
                        <input type='date' id='edit_due_date'>
                    </div>
                    
                    <div class='form-group'>
                        <select id='edit_category'>
                            <option value=''>No Category</option>";
        
        foreach ($categories as $category) {
            echo "<option value='" . (int)$category['id'] . "'>" . htmlspecialchars($category['name']) . "</option>";
        }
        
        echo "
                        </select>
                    </div>
                    
                    <button type='submit' onclick='updateTask()'>Update Task</button>
                    <button type='button' onclick='closeModal()' style='background: #6c757d;'>Cancel</button>
                </form>
            </div>
        </div>
        ";
        
        $this->addOptimizedJavaScript($filters);
        $this->pageEnd();
    }
    
    private function addOptimizedJavaScript($filters) {
        echo "
        <script>
        const csrfToken = document.getElementById('csrf_token').value;
        let currentFilters = {
            completed: '" . addslashes($filters['completed']) . "',
            priority: '" . addslashes($filters['priority']) . "',
            order_by: '" . addslashes($filters['order_by']) . "'
        };
        let currentPage = 1;
        let isLoading = false;
        let totalPages = 1;
        
        // Debounce function to prevent too many requests
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
        
        // Load todos with AJAX
        async function loadTodos(page = 1) {
            if (isLoading) return;
            isLoading = true;
            
            const container = document.getElementById('todos-container');
            if (container) container.innerHTML = '<div class=\"loading\">Loading tasks...</div>';
            
            try {
                // Build URL with filters
                const params = new URLSearchParams({
                    action: 'get_todos',
                    page: page,
                    completed: currentFilters.completed,
                    priority: currentFilters.priority,
                    order_by: currentFilters.order_by
                });
                
                const response = await fetch(`index.php?\${params.toString()}`);
                const data = await response.json();
                
                if (data.success) {
                    renderTodos(data.todos);
                    totalPages = data.total_pages || 1;
                    renderPagination(totalPages, page);
                    currentPage = page;
                } else {
                    if (container) container.innerHTML = '<div class=\"loading\" style=\"color: red;\">Error loading tasks</div>';
                }
            } catch (error) {
                console.error('Error:', error);
                if (container) container.innerHTML = '<div class=\"loading\" style=\"color: red;\">Error loading tasks</div>';
            } finally {
                isLoading = false;
            }
        }
        
        // Render todos list
        function renderTodos(todos) {
            const container = document.getElementById('todos-container');
            
            if (!todos || todos.length === 0) {
                container.innerHTML = '<div class=\"loading\">No tasks found. Create your first task above!</div>';
                return;
            }
            
            let html = '<ul class=\"todo-list\">';
            
            todos.forEach(todo => {
                const priorityClass = todo.priority == 1 ? 'priority-high' : (todo.priority == 2 ? 'priority-medium' : 'priority-low');
                const priorityText = todo.priority == 1 ? 'High' : (todo.priority == 2 ? 'Medium' : 'Low');
                const isCompleted = todo.is_completed === 't' || todo.is_completed === true;
                
                let isOverdue = false;
                let dueClass = 'due-date';
                if (todo.due_date && !isCompleted) {
                    const dueDate = new Date(todo.due_date);
                    const today = new Date();
                    today.setHours(0, 0, 0, 0);
                    isOverdue = dueDate < today;
                    dueClass = isOverdue ? 'due-date overdue' : 'due-date';
                }
                
                const completedClass = isCompleted ? 'todo-completed' : '';
                
                html += `
                    <li class='todo-item \${completedClass}' data-id='\${todo.id}'>
                        <div class='todo-content'>
                            <div class='todo-info'>
                                <div class='todo-task'>\${escapeHtml(todo.task)}</div>
                                <div class='todo-description'>\${escapeHtml(todo.description || '')}</div>
                                <div class='todo-meta'>
                                    <span class='priority \${priorityClass}'>\${priorityText} Priority</span>
                                    \${todo.due_date ? `<span class='\${dueClass}'>📅 \${formatDate(todo.due_date)}</span>` : ''}
                                </div>
                            </div>
                            <div class='todo-actions'>
                                <button class='btn-icon btn-toggle' onclick='toggleTodo(\${todo.id})'>✓</button>
                                <button class='btn-icon btn-edit' onclick='editTodo(\${todo.id})'>✎</button>
                                <button class='btn-icon btn-delete' onclick='deleteTodo(\${todo.id})'>🗑</button>
                            </div>
                        </div>
                    </li>
                `;
            });
            
            html += '</ul>';
            container.innerHTML = html;
        }
        
        // Render pagination
        function renderPagination(totalPages, currentPage) {
            const paginationDiv = document.getElementById('pagination');
            if (!paginationDiv) return;
            
            if (totalPages <= 1) {
                paginationDiv.innerHTML = '';
                return;
            }
            
            let html = '<div class=\"filter-bar\" style=\"justify-content: center;\">';
            
            // Previous button
            if (currentPage > 1) {
                html += `<button class='filter-btn' onclick='loadTodos(\${currentPage - 1})'>← Previous</button>`;
            }
            
            // Page numbers
            let startPage = Math.max(1, currentPage - 2);
            let endPage = Math.min(totalPages, currentPage + 2);
            
            if (startPage > 1) {
                html += `<button class='filter-btn' onclick='loadTodos(1)'>1</button>`;
                if (startPage > 2) html += `<span style='padding: 0 10px;'>...</span>`;
            }
            
            for (let i = startPage; i <= endPage; i++) {
                const activeClass = i === currentPage ? 'active' : '';
                html += `<button class='filter-btn \${activeClass}' onclick='loadTodos(\${i})'>\${i}</button>`;
            }
            
            if (endPage < totalPages) {
                if (endPage < totalPages - 1) html += `<span style='padding: 0 10px;'>...</span>`;
                html += `<button class='filter-btn' onclick='loadTodos(\${totalPages})'>\${totalPages}</button>`;
            }
            
            // Next button
            if (currentPage < totalPages) {
                html += `<button class='filter-btn' onclick='loadTodos(\${currentPage + 1})'>Next →</button>`;
            }
            
            html += '</div>';
            paginationDiv.innerHTML = html;
        }
        
        // Fixed applyFilter function
        const applyFilter = debounce(function(filterType, value, event = null) {
            if (filterType === 'completed') {
                currentFilters.completed = value;
                // Update active button states
                document.querySelectorAll('.filter-btn').forEach(btn => {
                    btn.classList.remove('active');
                    // Check if this button should be active based on its text content
                    const btnText = btn.textContent.trim().toLowerCase();
                    if ((value === 'all' && btnText === 'all') ||
                        (value === 'pending' && btnText === 'pending') ||
                        (value === 'completed' && btnText === 'completed')) {
                        btn.classList.add('active');
                    }
                });
            } else if (filterType === 'priority') {
                currentFilters.priority = value;
            } else if (filterType === 'order_by') {
                currentFilters.order_by = value;
            }
            
            // Update URL without reload
            const url = new URL(window.location);
            url.searchParams.set('completed', currentFilters.completed);
            url.searchParams.set('priority', currentFilters.priority);
            url.searchParams.set('order_by', currentFilters.order_by);
            window.history.pushState({}, '', url);
            
            loadTodos(1);
        }, 300);
        
        // Fixed addTask function
        async function addTask() {
            const taskInput = document.getElementById('task_title');
            if (!taskInput) return;
            
            const task = taskInput.value;
            if (!task.trim()) {
                showNotification('Please enter a task', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('task', task);
            
            const description = document.getElementById('task_description');
            if (description) formData.append('description', description.value);
            
            const priority = document.getElementById('task_priority');
            if (priority) formData.append('priority', priority.value);
            
            const dueDate = document.getElementById('task_due_date');
            if (dueDate && dueDate.value) formData.append('due_date', dueDate.value);
            
            const category = document.getElementById('task_category');
            if (category && category.value) formData.append('category_id', category.value);
            
            try {
                const response = await fetch('index.php?action=add_todo', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Clear form
                    if (taskInput) taskInput.value = '';
                    if (description) description.value = '';
                    if (dueDate) dueDate.value = '';
                    if (priority) priority.value = '2';
                    if (category) category.value = '';
                    
                    // Reload current page
                    loadTodos(currentPage);
                    updateStats();
                    showNotification('Task added successfully!', 'success');
                } else {
                    showNotification(data.message || 'Failed to add task', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('Error adding task', 'error');
            }
        }
        
        // Toggle todo with AJAX
        async function toggleTodo(id) {
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('id', id);
            
            try {
                const response = await fetch('index.php?action=toggle_todo', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Update the todo item UI without reload
                    const todoItem = document.querySelector(`li[data-id='\${id}']`);
                    if (todoItem) {
                        todoItem.classList.toggle('todo-completed');
                        // Update stats
                        updateStats();
                    }
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }
        
        // Delete todo with AJAX
        async function deleteTodo(id) {
            if (!confirm('Are you sure you want to delete this task?')) return;
            
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('id', id);
            
            try {
                const response = await fetch('index.php?action=delete_todo', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    loadTodos(currentPage);
                    updateStats();
                    showNotification('Task deleted successfully!', 'success');
                } else {
                    showNotification(data.message || 'Error deleting task', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('Error deleting task', 'error');
            }
        }
        
        // Update task with AJAX
        async function updateTask() {
            const todoId = document.getElementById('edit_todo_id').value;
            const task = document.getElementById('edit_task').value;
            
            if (!task.trim()) {
                showNotification('Please enter a task', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('todo_id', todoId);
            formData.append('task', task);
            formData.append('description', document.getElementById('edit_description').value);
            formData.append('priority', document.getElementById('edit_priority').value);
            formData.append('due_date', document.getElementById('edit_due_date').value);
            formData.append('category_id', document.getElementById('edit_category').value);
            
            try {
                const response = await fetch('index.php?action=update_todo', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    closeModal();
                    loadTodos(currentPage);
                    updateStats();
                    showNotification('Task updated successfully!', 'success');
                } else {
                    showNotification(data.message || 'Error updating task', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('Error updating task', 'error');
            }
        }
        
        // Edit todo (fetch and populate modal)
        async function editTodo(id) {
            try {
                const response = await fetch(`index.php?action=get_todo&id=\${id}`);
                const data = await response.json();
                
                if (data.success && data.todo) {
                    document.getElementById('edit_todo_id').value = data.todo.id;
                    document.getElementById('edit_task').value = data.todo.task;
                    document.getElementById('edit_description').value = data.todo.description || '';
                    document.getElementById('edit_priority').value = data.todo.priority;
                    document.getElementById('edit_due_date').value = data.todo.due_date || '';
                    document.getElementById('edit_category').value = data.todo.category_id || '';
                    document.getElementById('editModal').style.display = 'block';
                } else {
                    showNotification('Error loading task details', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('Error loading task details', 'error');
            }
        }
        
        // Update stats without full reload
        async function updateStats() {
            try {
                const response = await fetch('index.php?action=get_stats');
                const data = await response.json();
                if (data.success) {
                    // Update stats display
                    const statsContainer = document.getElementById('stats-container');
                    if (statsContainer) {
                        statsContainer.innerHTML = `
                            <div class='stat-card'>
                                <div class='stat-number'>\${data.stats.total}</div>
                                <div class='stat-label'>Total Tasks</div>
                            </div>
                            <div class='stat-card'>
                                <div class='stat-number'>\${data.stats.completed}</div>
                                <div class='stat-label'>Completed</div>
                            </div>
                            <div class='stat-card'>
                                <div class='stat-number'>\${data.stats.pending}</div>
                                <div class='stat-label'>Pending</div>
                            </div>
                            <div class='stat-card'>
                                <div class='stat-number'>\${data.stats.high_priority}</div>
                                <div class='stat-label'>High Priority</div>
                            </div>
                        `;
                    }
                }
            } catch (error) {
                console.error('Error updating stats:', error);
            }
        }
        
        // Helper functions
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        }
        
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `notification notification-\${type}`;
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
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
        
        // Load todos on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadTodos(1);
        });
        </script>
        ";
    }
    
    public function renderCategories($categories) {
        $this->pageStart('Manage Categories');
        $this->showMessages();
        
        echo "
        <div class='card'>
            <h2>Manage Categories</h2>
            
            <form method='POST'>
                <input type='hidden' name='csrf_token' value='" . htmlspecialchars($_SESSION['csrf_token']) . "'>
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
                        <div class='todo-task' style='color: " . htmlspecialchars($category['color']) . ";'>" . htmlspecialchars($category['name']) . "</div>
                    </div>
                    <div class='todo-actions'>
                        <a href='?action=categories&delete=" . (int)$category['id'] . "' class='btn-icon btn-delete' style='text-decoration: none; color: white;' onclick='return confirm(\"Delete this category? Tasks in this category will lose their category.\")'>Delete</a>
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
                <h3>" . htmlspecialchars($message) . "</h3>
            </div>
            <a href='javascript:history.back()' style='color: #667eea;'>Go Back</a>
        </div>
        ";
        
        $this->pageEnd();
    }
}
?>