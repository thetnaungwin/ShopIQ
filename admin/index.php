<?php
require_once '../config/database.php';
require_once '../classes/Product.php';
require_once '../classes/Category.php';
require_once '../classes/Order.php';
require_once '../classes/User.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$product = new Product();
$category = new Category();
$order = new Order();
$user = new User();

// Get dashboard stats
$stats = $order->getOrderStats();
$recentOrders = $order->getAllOrders(5);
$recentProducts = $product->getAllProducts(5);
$totalProducts = $product->getTotalCount();
// Match customers.php total count logic so both show the same number
$totalCustomers = $user->getTotalCount();
$categories = $category->getAllCategories();

// Debug: Log the stats for troubleshooting
error_log("Dashboard stats: " . json_encode($stats));
error_log("Total customers count: " . $totalCustomers);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - LuxeLane</title>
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

    <main class="main-content">
        <div class="container">
            <div class="admin-dashboard">
                <!-- Sidebar -->
                <aside class="admin-sidebar">
                    <nav class="admin-nav">
                        <a href="index.php" class="nav-item active">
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
                            <h1>Dashboard Overview</h1>
                            <p>Welcome back, <?php echo $_SESSION['first_name']; ?>!</p>
                        </div>
                    </div>

                    <!-- Stats Cards -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $stats['total_orders'] ?? 0; ?></h3>
                                <p>Total Orders</p>
                                <span class="stat-change positive">
                                    <i class="fas fa-arrow-up"></i>
                                    +<?php echo $stats['recent_orders'] ?? 0; ?> this week
                                </span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?php 
                                    $revenue = $stats['total_revenue'] ?? 0;
                                    if ($revenue > 0) {
                                        echo formatPrice($revenue);
                                    } else {
                                        echo '$0.00';
                                    }
                                ?></h3>
                                <p>Total Revenue</p>
                                <span class="stat-change <?php echo $revenue > 0 ? 'positive' : 'neutral'; ?>">
                                    <?php if ($revenue > 0): ?>
                                        <i class="fas fa-arrow-up"></i>
                                        +12% from last month
                                    <?php else: ?>
                                        <i class="fas fa-minus"></i>
                                        No revenue yet
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-box"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $totalProducts; ?></h3>
                                <p>Total Products</p>
                                <span class="stat-change neutral">
                                    <i class="fas fa-minus"></i>
                                    No change
                                </span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $totalCustomers; ?></h3>
                                <p>Total Customers</p>
                                <span class="stat-change positive">
                                    <i class="fas fa-arrow-up"></i>
                                    +45 this week
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Charts and Tables -->
                    <div class="dashboard-grid">
                        <!-- Recent Orders -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h3>Recent Orders</h3>
                                <a href="orders.php" class="btn btn-outline btn-sm">View All</a>
                            </div>
                            <div class="card-content">
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Order #</th>
                                                <th>Customer</th>
                                                <th>Status</th>
                                                <th>Total</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentOrders as $order): ?>
                                                <tr>
                                                    <td>
                                                        <a href="order-detail.php?id=<?php echo $order['id']; ?>" class="order-link">
                                                            <?php echo $order['order_number']; ?>
                                                        </a>
                                                    </td>
                                                    <td><?php echo $order['first_name'] . ' ' . $order['last_name']; ?></td>
                                                    <td>
                                                        <span class="status status-<?php echo $order['order_status']; ?>">
                                                            <?php echo ucfirst(str_replace('_', ' ', $order['order_status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo formatPrice($order['total_amount']); ?></td>
                                                    <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Top Products -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h3>Top Products</h3>
                                <a href="products.php" class="btn btn-outline btn-sm">View All</a>
                            </div>
                            <div class="card-content">
                                <div class="product-list">
                                    <?php foreach ($recentProducts as $product): ?>
                                        <div class="product-item">
                                            <div class="product-image">
                                                <img src="<?php echo $product['primary_image'] ?: '../assets/images/placeholder.jpg'; ?>" 
                                                     alt="<?php echo $product['name']; ?>">
                                            </div>
                                            <div class="product-info">
                                                <h4><?php echo $product['name']; ?></h4>
                                                <p><?php echo formatPrice($product['price']); ?></p>
                                                <div class="product-stats">
                                                    <span class="stock">Stock: <?php echo $product['stock_quantity']; ?></span>
                                                    <span class="status status-<?php echo $product['status']; ?>">
                                                        <?php echo ucfirst($product['status']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Order Status Chart -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h3>Order Status</h3>
                            </div>
                            <div class="card-content">
                                <div class="status-chart">
                                    <?php foreach ($stats['orders_by_status'] ?? [] as $status => $count): ?>
                                        <div class="status-item">
                                            <div class="status-info">
                                                <span class="status-label"><?php echo ucfirst(str_replace('_', ' ', $status)); ?></span>
                                                <span class="status-count"><?php echo $count; ?></span>
                                            </div>
                                            <div class="status-bar">
                                                <div class="status-fill" style="width: <?php echo ($count / max($stats['total_orders'], 1)) * 100; ?>%"></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h3>Quick Actions</h3>
                            </div>
                            <div class="card-content">
                                <div class="quick-actions">
                                    <a href="add-product.php" class="action-btn">
                                        <i class="fas fa-plus"></i>
                                        <span>Add Product</span>
                                    </a>
                                    <a href="orders.php" class="action-btn">
                                        <i class="fas fa-list"></i>
                                        <span>View Orders</span>
                                    </a>
                                    <a href="customers.php" class="action-btn">
                                        <i class="fas fa-users"></i>
                                        <span>Manage Customers</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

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
            display: flex;
            justify-content: space-between;
            align-items: center;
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
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: linear-gradient(135deg, var(--primary-orange) 0%, #ff8c42 100%);
            color: var(--white);
            padding: 1.5rem;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-content h3 {
            font-size: 2rem;
            margin-bottom: 0.25rem;
        }

        .stat-content p {
            margin-bottom: 0.5rem;
            opacity: 0.9;
        }

        .stat-change {
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .stat-change.positive {
            color: #4ade80;
        }

        .stat-change.negative {
            color: #f87171;
        }

        .stat-change.neutral {
            color: #94a3b8;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .dashboard-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            overflow: hidden;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-light);
        }

        .card-header h3 {
            margin: 0;
            font-size: 1.25rem;
            color: var(--text-dark);
        }

        .card-content {
            padding: 1.5rem;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th,
        .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border-light);
        }

        .data-table th {
            font-weight: 600;
            color: var(--text-dark);
            background: var(--bg-light);
        }

        .order-link {
            color: var(--primary-orange);
            text-decoration: none;
            font-weight: 500;
        }

        .order-link:hover {
            text-decoration: underline;
        }

        .product-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .product-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--bg-light);
            border-radius: 8px;
        }

        .product-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            overflow: hidden;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-info h4 {
            font-size: 14px;
            margin-bottom: 0.25rem;
            color: var(--text-dark);
        }

        .product-info p {
            font-size: 12px;
            color: var(--text-medium);
            margin-bottom: 0.5rem;
        }

        .product-stats {
            display: flex;
            gap: 1rem;
            font-size: 12px;
        }

        .stock {
            color: var(--text-medium);
        }

        .status-chart {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .status-item {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .status-info {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
        }

        .status-label {
            color: var(--text-medium);
        }

        .status-count {
            font-weight: 600;
            color: var(--text-dark);
        }

        .status-bar {
            height: 8px;
            background: var(--border-light);
            border-radius: 4px;
            overflow: hidden;
        }

        .status-fill {
            height: 100%;
            background: linear-gradient(135deg, var(--primary-orange) 0%, #ff8c42 100%);
            transition: width 0.3s ease;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            padding: 1.5rem;
            background: var(--bg-light);
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-medium);
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            background: var(--primary-orange);
            color: var(--white);
            transform: translateY(-2px);
        }

        .action-btn i {
            font-size: 1.5rem;
        }

        .action-btn span {
            font-size: 14px;
            font-weight: 500;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .admin-dashboard {
                grid-template-columns: 1fr;
            }
            
            .admin-sidebar {
                position: static;
                order: 2;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <script src="../assets/js/main.js"></script>
    <script>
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
                    window.location.replace('https://php-d5b13.wasmer.app');
                } else {
                    alert('Logout failed: ' + (result.message || 'Unknown error occurred'));
                }
            } catch (error) {
                console.error('Logout error:', error);
                // Even if there's an error, redirect to homepage
                window.location.replace('https://php-d5b13.wasmer.app');
            }
        }
    </script>
</body>
</html>
