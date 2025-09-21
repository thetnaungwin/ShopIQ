<?php
require_once '../config/database.php';
require_once '../classes/User.php';
require_once '../classes/Order.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$user = new User();
$order = new Order();

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'delete':
            $userId = (int)$_POST['user_id'];
            
            // Don't allow admin to delete themselves
            if ($userId === $_SESSION['user_id']) {
                $message = 'You cannot delete your own account.';
                $messageType = 'error';
            } else {
                if ($user->delete($userId)) {
                    $message = 'User account deleted successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to delete user account.';
                    $messageType = 'error';
                }
            }
            break;
            
        case 'toggle_status':
            $userId = (int)$_POST['user_id'];
            $currentStatus = $_POST['current_status'];
            $newStatus = $currentStatus === 'active' ? 'inactive' : 'active';
            
            // Don't allow admin to deactivate themselves
            if ($userId === $_SESSION['user_id']) {
                $message = 'You cannot deactivate your own account.';
                $messageType = 'error';
            } else {
                if ($user->updateStatus($userId, $newStatus)) {
                    $message = 'User status updated successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to update user status.';
                    $messageType = 'error';
                }
            }
            break;
    }
}

// Get users with pagination
$page = $_GET['page'] ?? 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$users = $user->getAll($limit, $offset, $search, $statusFilter);
$totalUsers = $user->getTotalCount($search, $statusFilter);
$totalPages = ceil($totalUsers / $limit);

// Get user statistics
$userStats = $user->getStats();

// Debug logging
error_log("Customers page - Users count: " . count($users));
error_log("Customers page - Total users: " . $totalUsers);
error_log("Customers page - User stats: " . json_encode($userStats));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers Management - LuxeLane Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="../index.php">
                        <img src="../assets/logo.png" alt="LuxeLane" style="height: 44px; width: 140px; display: block;">
                    </a>
                </div>
                <div class="user-actions">
                    <div class="action-item">
                        <a href="../index.php" class="action-link">
                            <i class="fas fa-home"></i>
                            <span class="action-text">View Store</span>
                        </a>
                    </div>
                    <div class="action-item user-menu">
                        <div class="dropdown">
                            <button class="dropdown-toggle">
                                <i class="fas fa-user"></i>
                                <span class="action-text"><?php echo $_SESSION['first_name']; ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="dropdown-menu">
                                <a href="../profile.php" class="dropdown-item">
                                    <i class="fas fa-user"></i> Profile
                                </a>
                                <div class="dropdown-divider"></div>
                                <a href="#" id="logoutBtnAdmin" class="dropdown-item">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="admin-dashboard">
            <!-- Sidebar -->
            <aside class="admin-sidebar">
                <nav class="admin-nav">
                    <a href="index.php" class="nav-item">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="products.php" class="nav-item">
                        <i class="fas fa-box"></i>
                        <span>Products</span>
                    </a>
                    <a href="categories.php" class="nav-item">
                        <i class="fas fa-tags"></i>
                        <span>Categories</span>
                    </a>
                    <a href="orders.php" class="nav-item">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Orders</span>
                    </a>
                        <a href="customers.php" class="nav-item active">
                            <i class="fas fa-users"></i>
                            <span>Customers</span>
                        </a>
                </nav>
            </aside>

            <!-- Main Content -->
            <div class="admin-content">
                <div class="page-header">
                    <div class="page-title">
                        <h1>Customers Management</h1>
                        <p>Manage customer accounts and information</p>
                    </div>
                </div>

                <?php if (isset($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Customer Statistics -->
                <div class="stats-grid mb-2">
                    <div class="stat-card" style="grid-column: 1 / -1;">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $userStats['total_users'] ?? 0; ?></h3>
                            <p>Total Customers</p>
                        </div>
                    </div>
                </div>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $userStats['active_users'] ?? 0; ?></h3>
                            <p>Active</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-times"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $userStats['inactive_users'] ?? 0; ?></h3>
                            <p>Inactive</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $userStats['admin_users'] ?? 0; ?></h3>
                            <p>Admins</p>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filters-section">
                    <form method="GET" class="filters-form">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Search customers..." 
                                   value="<?php echo htmlspecialchars($search); ?>" class="form-input">
                        </div>
                        <div class="filter-group">
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>
                                <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline">
                            <i class="fas fa-search"></i>
                            Filter
                        </button>
                        <a href="customers.php" class="btn btn-outline">
                            <i class="fas fa-times"></i>
                            Clear
                        </a>
                    </form>
                </div>

                <!-- Customers Table -->
                <div class="table-section">
                    <div class="table-header">
                        <h3>Customers (<?php echo $totalUsers; ?> total)</h3>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">No customers found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $usr): ?>
                                        <tr>
                                            <td>
                                                <div class="customer-info">
                                                    <h4><?php echo htmlspecialchars($usr['first_name'] . ' ' . $usr['last_name']); ?></h4>
                                                    <p class="text-muted">@<?php echo htmlspecialchars($usr['username']); ?></p>
                                                </div>
                                            </td>
                                            <td>
                                                <a href="mailto:<?php echo htmlspecialchars($usr['email']); ?>" class="email-link">
                                                    <?php echo htmlspecialchars($usr['email']); ?>
                                                </a>
                                            </td>
                                            <td>
                                                <?php if ($usr['phone']): ?>
                                                    <a href="tel:<?php echo htmlspecialchars($usr['phone']); ?>" class="phone-link">
                                                        <?php echo htmlspecialchars($usr['phone']); ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">Not provided</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="role-badge role-<?php echo $usr['role']; ?>">
                                                    <?php echo ucfirst($usr['role']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $usr['status']; ?>">
                                                    <?php echo ucfirst($usr['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($usr['created_at'])); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <?php if ($usr['id'] !== $_SESSION['user_id']): ?>
                                                        <form method="POST" style="display: inline;" 
                                                              onsubmit="return confirm('Are you sure you want to toggle this user status?')">
                                                            <input type="hidden" name="action" value="toggle_status">
                                                            <input type="hidden" name="user_id" value="<?php echo $usr['id']; ?>">
                                                            <input type="hidden" name="current_status" value="<?php echo $usr['status']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline" 
                                                                    title="<?php echo $usr['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                                                <i class="fas fa-<?php echo $usr['status'] === 'active' ? 'pause' : 'play'; ?>"></i>
                                                            </button>
                                                        </form>
                                                        
                                                        <form method="POST" style="display: inline;" 
                                                              onsubmit="return confirm('Are you sure you want to delete this user account? This action cannot be undone.')">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="user_id" value="<?php echo $usr['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="text-muted">Self</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($search); ?>" 
                                   class="page-btn">
                                    <i class="fas fa-chevron-left"></i>
                                    Previous
                                </a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($search); ?>" 
                                   class="page-btn <?php echo $i === $page ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($search); ?>" 
                                   class="page-btn">
                                    Next
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <style>
        .admin-dashboard {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 2rem;
            min-height: calc(100vh - 80px);
        }

        .admin-sidebar {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            padding: 1.5rem;
            height: fit-content;
        }

        .admin-nav {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            color: var(--text-medium);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .nav-item:hover,
        .nav-item.active {
            background: var(--primary-orange-light);
            color: var(--primary-orange);
        }

        .admin-content {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            padding: 2rem;
        }

        .page-header {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-light);
        }

        .page-title h1 {
            font-size: 1.75rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .page-title p {
            color: var(--text-medium);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--bg-light);
            padding: 1.5rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: var(--primary-orange);
            color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        .stat-content h3 {
            font-size: 1.5rem;
            margin-bottom: 0.25rem;
            color: var(--text-dark);
        }

        .stat-content p {
            color: var(--text-medium);
            margin: 0;
        }

        .filters-section {
            background: var(--bg-light);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }

        .filters-form {
            display: flex;
            gap: 1rem;
            align-items: end;
        }

        .filter-group {
            flex: 1;
        }

        .form-input,
        .form-select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid var(--border-light);
            border-radius: 8px;
            font-size: 14px;
        }

        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--primary-orange);
        }

        .table-section {
            margin-top: 2rem;
        }

        .table-header {
            margin-bottom: 1rem;
        }

        .table-header h3 {
            font-size: 1.25rem;
            color: var(--text-dark);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
        }

        .data-table th,
        .data-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-light);
        }

        .data-table th {
            background: var(--bg-light);
            font-weight: 600;
            color: var(--text-dark);
        }

        .customer-info h4 {
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
            color: var(--text-dark);
        }

        .customer-info p {
            font-size: 0.75rem;
            color: var(--text-medium);
            margin: 0;
        }

        .email-link,
        .phone-link {
            color: var(--primary-orange);
            text-decoration: none;
        }

        .email-link:hover,
        .phone-link:hover {
            text-decoration: underline;
        }

        .role-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: capitalize;
        }

        .role-badge.role-admin {
            background: #d1ecf1;
            color: #0c5460;
        }

        .role-badge.role-customer {
            background: #d4edda;
            color: #155724;
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: capitalize;
        }

        .status-badge.status-active {
            background: var(--accent-green-light);
            color: var(--accent-green);
        }

        .status-badge.status-inactive {
            background: var(--accent-blue-light);
            color: var(--text-dark);
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-sm {
            padding: 0.5rem;
            font-size: 0.75rem;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
            border: none;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .page-btn {
            padding: 0.5rem 0.75rem;
            border: 2px solid var(--border-light);
            background: var(--white);
            color: var(--text-medium);
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .page-btn:hover,
        .page-btn.active {
            border-color: var(--primary-orange);
            background: var(--primary-orange);
            color: var(--white);
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background: var(--accent-green-light);
            color: var(--accent-green);
            border: 1px solid var(--accent-green);
        }

        .alert-error {
            background: var(--accent-blue-light);
            color: var(--text-dark);
            border: 1px solid var(--border-light);
        }

        .text-center {
            text-align: center;
        }

        .text-muted {
            color: var(--text-medium);
        }

        @media (max-width: 768px) {
            .admin-dashboard {
                grid-template-columns: 1fr;
            }

            .filters-form {
                flex-direction: column;
            }

            .table-responsive {
                overflow-x: auto;
            }

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>

    <script src="../assets/js/main.js"></script>
    <script>
        // Set login state for JavaScript
        document.body.classList.add('logged-in');
        window.user = {
            id: <?php echo $_SESSION['user_id']; ?>,
            name: '<?php echo $_SESSION['first_name']; ?>',
            email: '<?php echo $_SESSION['email']; ?>'
        };
        
        // Handle logout functionality
        document.addEventListener('DOMContentLoaded', function() {
            const logoutBtn = document.getElementById('logoutBtnAdmin');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    if (confirm('Are you sure you want to logout?')) {
                        // Use AJAX logout to properly destroy session
                        handleAdminLogout();
                    }
                });
            }
        });

        // Admin logout function
        async function handleAdminLogout() {
            try {
                const formData = new FormData();
                formData.append('action', 'logout');

                const response = await fetch('../auth.php', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const responseText = await response.text();
                
                let result;
                try {
                    result = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    throw new Error('Invalid JSON response from server');
                }
                
                if (result.success) {
                    // Clear JavaScript user data immediately
                    window.user = null;
                    document.body.classList.remove('logged-in');
                    
                    // Redirect to homepage immediately
                    window.location.replace('https://php-d5b13.wasmer.app/');
                } else {
                    alert('Logout failed: ' + (result.message || 'Unknown error occurred'));
                }
            } catch (error) {
                console.error('Logout error:', error);
                // Even if there's an error, redirect to homepage
                window.location.replace('https://php-d5b13.wasmer.app/');
            }
        }
    </script>
</body>
</html>
