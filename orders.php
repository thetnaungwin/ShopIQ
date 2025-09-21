<?php
require_once 'config/database.php';
require_once 'classes/Order.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('products.php');
}

$order = new Order();
$userId = $_SESSION['user_id'];

// Handle order cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_order') {
    header('Content-Type: application/json');
    
    $orderId = $_POST['order_id'] ?? null;
    if ($orderId) {
        $result = $order->updateOrderStatus($orderId, 'cancelled', $userId);
        echo json_encode($result);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    }
    exit;
}

// Get pagination parameters
$page = $_GET['page'] ?? 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get user's orders
$orders = $order->getOrdersByUser($userId, $limit, $offset);


// Get total order count for pagination
$conn = getDB();
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ? AND order_status != 'cancelled'");
$stmt->execute([$userId]);
$totalOrders = $stmt->fetch()['count'];
$totalPages = ceil($totalOrders / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - LuxeLane</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="orders-page">
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="index.php">
                        <img src="assets/logo.png" alt="LuxeLane" style="height: 44px; width: 140px; display: block;">
                    </a>
                </div>
                <div class="search-bar">
                    <form id="searchForm" class="search-form" action="products.php">
                        <input type="text" id="searchInput" name="search" placeholder="Search products..." class="search-input">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                <div class="user-actions">
                    <div class="action-item">
                        <a href="wishlist.php" class="action-link">
                            <i class="far fa-heart"></i>
                            <span class="action-text">Wishlist</span>
                            <span class="badge" id="wishlistCount">0</span>
                        </a>
                    </div>
                    <div class="action-item">
                        <a href="cart.php" class="action-link">
                            <i class="fas fa-shopping-cart"></i>
                            <span class="action-text">Cart</span>
                            <span class="badge" id="cartCount">0</span>
                        </a>
                    </div>
                    <?php if (isLoggedIn()): ?>
                        <div class="action-item user-menu">
                            <div class="dropdown">
                                <button class="dropdown-toggle">
                                    <i class="fas fa-user"></i>
                                    <span class="action-text"><?php echo $_SESSION['first_name']; ?></span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="dropdown-menu">
                                    <a href="profile.php" class="dropdown-item">
                                        <i class="fas fa-user"></i> Profile
                                    </a>
                                    <a href="orders.php" class="dropdown-item active">
                                        <i class="fas fa-box"></i> Orders
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a href="#" id="logoutBtn" class="dropdown-item">
                                        <i class="fas fa-sign-out-alt"></i> Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="auth-buttons">
                            <button class="btn btn-icon btn-primary" id="loginBtn" aria-label="Login" title="Login">
                                <img src="https://cdn-icons-png.flaticon.com/512/6681/6681204.png" alt="Login" width="20" height="20">
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Navigation -->
    <nav class="navigation">
        <div class="container">
            <div class="nav-content">
                <ul class="nav-menu">
                    <li><a href="index.php" class="nav-link">Home</a></li>
                    <li class="nav-dropdown">
                        <a href="products.php" class="nav-link dropdown-toggle">
                            All Products
                            <i class="fas fa-chevron-down"></i>
                        </a>
                        <div class="nav-dropdown-menu">
                            <a href="products.php?category=1" class="dropdown-item">
                                <i class="fas fa-couch"></i> Furniture
                            </a>
                            <a href="products.php?category=2" class="dropdown-item">
                                <i class="fas fa-tshirt"></i> Clothing
                            </a>
                            <a href="products.php?category=3" class="dropdown-item">
                                <i class="fas fa-shoe-prints"></i> Shoes
                            </a>
                            <a href="products.php?category=4" class="dropdown-item">
                                <i class="fas fa-gem"></i> Accessories
                            </a>
                        </div>
                    </li>
                    <li><a href="orders.php" class="nav-link active">My Orders</a></li>
                    <li><a href="blog.php" class="nav-link">Blog</a></li>
                    <li><a href="about.php" class="nav-link">About Us</a></li>
                    <li><a href="contact.php" class="nav-link">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <div class="container">
            <div class="orders-page">
                <!-- Breadcrumb -->
                <nav class="breadcrumb">
                    <a href="index.php">Home</a>
                    <i class="fas fa-chevron-right"></i>
                    <span>My Orders</span>
                </nav>

                <!-- Page Header -->
                <div class="page-header">
                    <h1>My Orders</h1>
                    <p>Track and manage your orders</p>
                    
                </div>

                <!-- Orders List -->
                <div class="orders-content">
                    <?php if (empty($orders)): ?>
                        <div class="no-orders">
                            <div class="no-orders-icon">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <h3>No Orders Yet</h3>
                            <p>You haven't placed any orders yet. Start shopping to see your orders here!</p>
                            <a href="products.php" class="btn btn-primary">
                                <i class="fas fa-shopping-cart"></i>
                                Start Shopping
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="orders-list">
                            <?php foreach ($orders as $orderData): ?>
                                <div class="order-card">
                                    <div class="order-header">
                                        <div class="order-info">
                                            <h3>Order #<?php echo $orderData['order_number']; ?></h3>
                                            <p class="order-date">
                                                <i class="fas fa-calendar"></i>
                                                <?php echo date('F j, Y', strtotime($orderData['created_at'])); ?>
                                            </p>
                                        </div>
                                        <div class="order-status">
                                            <span class="status status-<?php echo $orderData['order_status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $orderData['order_status'])); ?>
                                            </span>
                                            <span class="status status-<?php echo $orderData['payment_status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $orderData['payment_status'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="order-items">
                                        <?php foreach ($orderData['items'] as $item): ?>
                                            <div class="order-item">
                                                <div class="item-image">
                                                    <img src="<?php echo $item['image'] ?: 'assets/images/placeholder.jpg'; ?>" 
                                                         alt="<?php echo $item['name']; ?>">
                                                </div>
                                                <div class="item-details">
                                                    <h4><?php echo $item['name']; ?></h4>
                                                    <p>SKU: <?php echo $item['sku']; ?></p>
                                                    <div class="item-meta">
                                                        <span>Qty: <?php echo $item['quantity']; ?></span>
                                                        <span>Price: <?php echo formatPrice($item['price']); ?></span>
                                                    </div>
                                                </div>
                                                <div class="item-total">
                                                    <?php echo formatPrice($item['price'] * $item['quantity']); ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <div class="order-footer">
                                        <div class="order-total">
                                            <span>Total: <strong><?php echo formatPrice($orderData['total_amount']); ?></strong></span>
                                        </div>
                                        <div class="order-actions">
                                            <a href="order-confirmation.php?order_id=<?php echo $orderData['id']; ?>" 
                                               class="btn btn-outline btn-sm">
                                                <i class="fas fa-eye"></i>
                                                View Details
                                            </a>
                                            <?php if ($orderData['order_status'] === 'pending'): ?>
                                                <button class="btn btn-primary btn-sm" onclick="cancelOrder(<?php echo $orderData['id']; ?>)">
                                                    <i class="fas fa-times"></i>
                                                    Cancel Order
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>" class="page-btn">
                                        <i class="fas fa-chevron-left"></i>
                                        Previous
                                    </a>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <a href="?page=<?php echo $i; ?>" 
                                       class="page-btn <?php echo $i === $page ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>" class="page-btn">
                                        Next
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <style>
        .main-content {
            padding: 2rem 0;
        }
        
        .orders-page {
            padding: 0;
        }
        
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            color: var(--text-medium);
        }
        
        .breadcrumb a {
            color: var(--primary-orange);
        }
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: var(--white);
        }
        
        .page-header p {
            color: var(--text-medium);
        }
        
        .no-orders {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
        }
        
        .no-orders-icon {
            font-size: 4rem;
            color: var(--text-light);
            margin-bottom: 1rem;
        }
        
        .no-orders h3 {
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }
        
        .no-orders p {
            color: var(--text-medium);
            margin-bottom: 2rem;
        }
        
        .orders-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .order-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            overflow: hidden;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-light);
            background: var(--primary-orange-light);
        }
        
        .order-info h3 {
            margin-bottom: 0.25rem;
            color: var(--text-dark);
        }
        
        .order-date {
            color: var(--text-medium);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .order-status {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            align-items: flex-end;
        }
        
        .status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .status-pending {
            background: var(--accent-blue-light);
            color: var(--primary-orange);
        }
        
        .status-processing {
            background: var(--accent-green-light);
            color: var(--primary-orange);
        }
        
        .status-shipped {
            background: var(--accent-green);
            color: var(--primary-orange);
        }
        
        .status-delivered {
            background: var(--accent-green-light);
            color: var(--primary-orange);
        }
        
        .status-paid {
            background: var(--accent-green);
            color: var(--primary-orange);
        }
        
        .status-pending {
            background: var(--accent-blue-light);
            color: var(--text-dark);
        }
        
        .order-items {
            padding: 1.5rem;
        }
        
        .order-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid var(--border-light);
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-details h4 {
            font-size: 14px;
            margin-bottom: 0.25rem;
            color: var(--text-dark);
        }
        
        .item-details p {
            font-size: 12px;
            color: var(--text-medium);
            margin-bottom: 0.5rem;
        }
        
        .item-meta {
            display: flex;
            gap: 1rem;
            font-size: 12px;
            color: var(--text-medium);
        }
        
        .item-total {
            font-weight: 700;
            color: var(--text-dark);
        }
        
        .order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-top: 1px solid var(--border-light);
            background: var(--primary-orange-light);
        }
        
        .order-total {
            font-size: 1.125rem;
            color: var(--text-dark);
        }
        
        .order-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 14px;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 3rem;
        }
        
        .page-btn {
            padding: 8px 12px;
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
        
        .nav-link.active {
            color: var(--white);
        }
        
        .dropdown-item.active {
            background: var(--primary-orange-light);
            color: var(--primary-orange);
            font-weight: 600;
        }
        
        .dropdown-item.active:hover {
            background: var(--primary-orange);
            color: var(--white);
        }
        
        /* Toast Notification Styles */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 2000;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .toast {
            background: var(--white);
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 300px;
            max-width: 400px;
            transform: translateX(100%);
            opacity: 0;
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-orange);
        }

        .toast.show {
            transform: translateX(0);
            opacity: 1;
        }

        .toast.success {
            border-left-color: var(--accent-green);
        }

        .toast.error {
            border-left-color: var(--primary-orange);
        }

        .toast.warning {
            border-left-color: var(--accent-blue);
        }

        .toast-icon {
            font-size: 1.25rem;
            flex-shrink: 0;
        }

        .toast.success .toast-icon {
            color: var(--accent-green);
        }

        .toast.error .toast-icon {
            color: var(--primary-orange);
        }

        .toast.warning .toast-icon {
            color: var(--accent-blue);
        }

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.25rem;
        }

        .toast-message {
            color: var(--text-medium);
            font-size: 0.9rem;
        }

        .toast-close {
            background: none;
            border: none;
            font-size: 1.25rem;
            cursor: pointer;
            color: var(--text-light);
            padding: 0;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toast-close:hover {
            color: var(--text-medium);
        }

        /* Loading Spinner Styles */
        .loading-spinner {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            z-index: 3000;
            align-items: center;
            justify-content: center;
        }

        .loading-spinner.active {
            display: flex;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid var(--border-light);
            border-top: 4px solid var(--primary-orange);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 1rem 0;
            }
            
            .order-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
            
            .order-status {
                align-items: flex-start;
            }
            
            .order-footer {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
            
            .order-actions {
                width: 100%;
                justify-content: flex-start;
            }
            
            .order-item {
                flex-direction: column;
                text-align: center;
            }
            
            .item-details {
                text-align: center;
            }
        }
    </style>

    <!-- Toast Container -->
    <div id="toastContainer" class="toast-container"></div>

    <!-- Loading Spinner -->
    <div id="loadingSpinner" class="loading-spinner">
        <div class="spinner"></div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        // Set login state for JavaScript
        <?php if (isLoggedIn()): ?>
            document.body.classList.add('logged-in');
            window.user = {
                id: <?php echo $_SESSION['user_id']; ?>,
                name: '<?php echo $_SESSION['first_name']; ?>',
                email: '<?php echo $_SESSION['email']; ?>'
            };
        <?php endif; ?>
        
        // Update cart and wishlist counts
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
            updateWishlistCount();
        });
        
        // Cancel Order Function
        function cancelOrder(orderId) {
            if (confirm('Are you sure you want to cancel this order?')) {
                showLoading(true);
                
                fetch('orders.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=cancel_order&order_id=${orderId}`
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        showToast('success', 'Order Cancelled', result.message);
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000);
                    } else {
                        showToast('error', 'Error', result.message);
                    }
                })
                .catch(error => {
                    showToast('error', 'Error', 'Something went wrong. Please try again.');
                })
                .finally(() => {
                    showLoading(false);
                });
            }
        }
    </script>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>LuxeLane</h4>
                    <p>Your one-stop destination for modern furniture, fashion, and lifestyle products.</p>
                    <div class="social-links">
                        <a href="#" aria-label="Follow us on Facebook">
                            <i class="fab fa-facebook"></i>
                        </a>
                        <a href="#" aria-label="Follow us on Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" aria-label="Follow us on Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" aria-label="Subscribe to our YouTube channel">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h5>Quick Links</h5>
                    <ul>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="blog.php">Blog</a></li>
                        <li><a href="products.php">All Products</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h5>Customer Service</h5>
                    <ul>
                        <li><a href="orders.php">My Orders</a></li>
                        <li><a href="wishlist.php">Wishlist</a></li>
                        <li><a href="cart.php">Shopping Cart</a></li>
                        <li><a href="profile.php">My Account</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h5>Contact Info</h5>
                    <div class="contact-info">
                        <p>
                            <i class="fas fa-phone"></i> 
                            <a href="tel:+15551234567">+1 (555) 123-4567</a>
                        </p>
                        <p>
                            <i class="fas fa-envelope"></i> 
                            <a href="mailto:info@luxelane.com">info@luxelane.com</a>
                        </p>
                        <p>
                            <i class="fas fa-map-marker-alt"></i> 
                            123 Commerce St, City, State 12345
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <div class="footer-bottom-content">
                    <p>&copy; <?php echo date('Y'); ?> LuxeLane. All rights reserved.</p>
                    <div class="footer-links">
                        <a href="privacy.php">Privacy Policy</a>
                        <a href="terms.php">Terms of Service</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
