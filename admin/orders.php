<?php
require_once '../config/database.php';
require_once '../classes/Order.php';
require_once '../classes/User.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$order = new Order();
$user = new User();

// Handle order actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update_status':
            $orderId = (int)$_POST['order_id'];
            $newStatus = $_POST['status'];
            
            if ($order->updateStatus($orderId, $newStatus)) {
                $message = 'Order status updated successfully.';
                $messageType = 'success';
            } else {
                $message = 'Failed to update order status.';
                $messageType = 'error';
            }
            break;
            
        case 'delete':
            $orderId = (int)$_POST['order_id'];
            
            if ($order->delete($orderId)) {
                $message = 'Order deleted successfully.';
                $messageType = 'success';
            } else {
                $message = 'Failed to delete order.';
                $messageType = 'error';
            }
            break;
    }
}

// Get orders with pagination
$page = $_GET['page'] ?? 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$orders = $order->getAll($limit, $offset, $statusFilter, $search);
$totalOrders = $order->getTotalCount($statusFilter, $search);
$totalPages = ceil($totalOrders / $limit);

// Get order statistics
$orderStats = $order->getStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management - LuxeLane Admin</title>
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
                    <a href="orders.php" class="nav-item active">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Orders</span>
                    </a>
                        <a href="customers.php" class="nav-item">
                            <i class="fas fa-users"></i>
                            <span>Customers</span>
                        </a>
                </nav>
            </aside>

            <!-- Main Content -->
            <div class="admin-content">
                <div class="page-header">
                    <div class="page-title">
                        <h1>Orders Management</h1>
                        <p>Manage customer orders and track fulfillment</p>
                    </div>
                </div>

                <?php if (isset($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Order Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $orderStats['total_orders'] ?? 0; ?></h3>
                            <p>Total Orders</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $orderStats['pending_orders'] ?? 0; ?></h3>
                            <p>Pending</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $orderStats['delivered_orders'] ?? 0; ?></h3>
                            <p>Delivered</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-content">
                            <h3>$<?php echo number_format($orderStats['total_revenue'] ?? 0, 2); ?></h3>
                            <p>Total Revenue</p>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filters-section">
                    <form method="GET" class="filters-form">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Search orders..." 
                                   value="<?php echo htmlspecialchars($search); ?>" class="form-input">
                        </div>
                        <div class="filter-group">
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>
                                <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $statusFilter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $statusFilter === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $statusFilter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline">
                            <i class="fas fa-search"></i>
                            Filter
                        </button>
                        <a href="orders.php" class="btn btn-outline">
                            <i class="fas fa-times"></i>
                            Clear
                        </a>
                    </form>
                </div>

                <!-- Orders Table -->
                <div class="table-section">
                    <div class="table-header">
                        <h3>Orders (<?php echo $totalOrders; ?> total)</h3>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($orders)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No orders found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($orders as $ord): ?>
                                        <tr>
                                            <td>
                                                <a href="order-detail.php?id=<?php echo $ord['id']; ?>" class="order-link">
                                                    #<?php echo $ord['order_number']; ?>
                                                </a>
                                            </td>
                                            <td>
                                                <div class="customer-info">
                                                    <h4><?php echo htmlspecialchars($ord['first_name'] . ' ' . $ord['last_name']); ?></h4>
                                                    <p class="text-muted"><?php echo htmlspecialchars($ord['email']); ?></p>
                                                </div>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($ord['created_at'])); ?></td>
                                            <td>
                                                <span class="price-amount">$<?php echo number_format($ord['total_amount'], 2); ?></span>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $ord['order_status']; ?>">
                                                    <?php echo ucfirst($ord['order_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-outline dropdown-toggle" title="Update Status">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <div class="dropdown-menu">
                                                            <form method="POST" class="status-form">
                                                                <input type="hidden" name="action" value="update_status">
                                                                <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                                                <button type="submit" name="status" value="pending" 
                                                                        class="dropdown-item <?php echo $ord['order_status'] === 'pending' ? 'active' : ''; ?>">
                                                                    Pending
                                                                </button>
                                                                <button type="submit" name="status" value="processing" 
                                                                        class="dropdown-item <?php echo $ord['order_status'] === 'processing' ? 'active' : ''; ?>">
                                                                    Processing
                                                                </button>
                                                                <button type="submit" name="status" value="shipped" 
                                                                        class="dropdown-item <?php echo $ord['order_status'] === 'shipped' ? 'active' : ''; ?>">
                                                                    Shipped
                                                                </button>
                                                                <button type="submit" name="status" value="delivered" 
                                                                        class="dropdown-item <?php echo $ord['order_status'] === 'delivered' ? 'active' : ''; ?>">
                                                                    Delivered
                                                                </button>
                                                                <button type="submit" name="status" value="cancelled" 
                                                                        class="dropdown-item <?php echo $ord['order_status'] === 'cancelled' ? 'active' : ''; ?>">
                                                                    Cancelled
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                    
                                                    <form method="POST" style="display: inline;" 
                                                          onsubmit="return confirm('Are you sure you want to delete this order? This action cannot be undone.')">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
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

        .order-link {
            color: var(--primary-orange);
            text-decoration: none;
            font-weight: 500;
        }

        .order-link:hover {
            text-decoration: underline;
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

        .price-amount {
            font-weight: 600;
            color: var(--text-dark);
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: capitalize;
        }

        .status-badge.status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-badge.status-processing {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-badge.status-shipped {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.status-delivered {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-badge.status-cancelled {
            background: #f8d7da;
            color: #721c24;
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

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--white);
            border: 1px solid var(--border-light);
            border-radius: 8px;
            box-shadow: 0 4px 20px var(--shadow-light);
            min-width: 150px;
            z-index: 1000;
            display: none;
        }

        .dropdown:hover .dropdown-menu {
            display: block;
        }

        .status-form {
            margin: 0;
        }

        .dropdown-item {
            display: block;
            width: 100%;
            padding: 0.5rem 1rem;
            border: none;
            background: none;
            text-align: left;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .dropdown-item:hover {
            background: var(--bg-light);
        }

        .dropdown-item.active {
            background: var(--primary-orange-light);
            color: var(--primary-orange);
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
