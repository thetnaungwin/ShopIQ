<?php
/**
 * LuxeLane User Profile Page
 * 
 * Comprehensive user profile management featuring:
 * - Personal information editing
 * - Password change functionality
 * - Order history
 * - Wishlist management
 * - Account settings
 * - Profile picture upload
 * 
 * @author LuxeLane Team
 * @version 1.0.0
 */

// ============================================================================
// CONFIGURATION & DEPENDENCIES
// ============================================================================

require_once 'config/database.php';
require_once 'classes/User.php';
require_once 'classes/Order.php';
require_once 'classes/Product.php';
require_once 'classes/Cart.php';

// ============================================================================
// AUTHENTICATION CHECK
// ============================================================================

if (!isLoggedIn()) {
    redirect('auth.php');
}

// ============================================================================
// DATA INITIALIZATION
// ============================================================================

$user = new User();
$order = new Order();
$product = new Product();
$wishlist = new Wishlist();

$userId = $_SESSION['user_id'];
$userData = $user->getUserById($userId);

if (!$userData) {
    redirect('auth.php');
}

// ============================================================================
// FORM PROCESSING
// ============================================================================

$message = '';
$messageType = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'update_profile':
            $profileData = [
                'first_name' => sanitize($_POST['first_name']),
                'last_name' => sanitize($_POST['last_name']),
                'phone' => sanitize($_POST['phone']),
                'address' => sanitize($_POST['address']),
                'city' => sanitize($_POST['city']),
                'state' => sanitize($_POST['state']),
                'zip_code' => sanitize($_POST['zip_code']),
                'country' => sanitize($_POST['country'])
            ];
            
            $result = $user->updateProfile($userId, $profileData);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'error';
            
            if ($result['success']) {
                $userData = $user->getUserById($userId); // Refresh user data
            }
            break;
            
        case 'change_password':
            $currentPassword = $_POST['current_password'];
            $newPassword = $_POST['new_password'];
            $confirmPassword = $_POST['confirm_password'];
            
            if ($newPassword !== $confirmPassword) {
                $message = 'New passwords do not match';
                $messageType = 'error';
            } elseif (strlen($newPassword) < 6) {
                $message = 'Password must be at least 6 characters long';
                $messageType = 'error';
            } else {
                $result = $user->changePassword($userId, $currentPassword, $newPassword);
                $message = $result['message'];
                $messageType = $result['success'] ? 'success' : 'error';
            }
            break;
    }
}

// ============================================================================
// DATA FETCHING
// ============================================================================

// Get user orders
$userOrders = $order->getOrdersByUserId($userId);

// Fix status column name if needed
foreach ($userOrders as &$orderItem) {
    if (isset($orderItem['order_status']) && !isset($orderItem['status'])) {
        $orderItem['status'] = $orderItem['order_status'];
    }
}

// Get user wishlist
$wishlistItems = $wishlist->getWishlistItems($userId);

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================

/**
 * Format date for display
 */
function formatDate($date) {
    return date('M j, Y', strtotime($date));
}

/**
 * Get order status badge class
 */
function getStatusBadgeClass($status) {
    $classes = [
        'pending' => 'badge-warning',
        'processing' => 'badge-info',
        'shipped' => 'badge-primary',
        'delivered' => 'badge-success',
        'cancelled' => 'badge-danger'
    ];
    return $classes[$status] ?? 'badge-secondary';
}

/**
 * Get order status icon
 */
function getStatusIcon($status) {
    $icons = [
        'pending' => 'clock',
        'processing' => 'cog',
        'shipped' => 'truck',
        'delivered' => 'check-circle',
        'cancelled' => 'times-circle'
    ];
    return $icons[$status] ?? 'question-circle';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage your LuxeLane account, view orders, and update your profile information.">
    <meta name="robots" content="noindex, nofollow">
    
    <title>My Profile - LuxeLane</title>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom Profile Styles -->
    <style>
        /* Profile Page Specific Styles */
        .profile-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }
        
        .profile-header {
            background: var(--gradient-primary);
            color: var(--white);
            padding: 3rem 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 3rem;
            border: 4px solid rgba(255, 255, 255, 0.3);
        }
        
        .profile-name {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .profile-email {
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .profile-tabs {
            display: flex;
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .tab-button {
            flex: 1;
            padding: 1rem 2rem;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            border-bottom: 3px solid transparent;
        }
        
        .tab-button.active {
            background: var(--primary-orange);
            color: var(--white);
            border-bottom-color: var(--accent-green);
        }
        
        .tab-button:hover:not(.active) {
            background: var(--primary-orange-light);
        }
        
        .tab-content {
            display: none;
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            padding: 2rem;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .form-section {
            margin-bottom: 2rem;
        }
        
        .form-section h3 {
            color: var(--text-dark);
            margin-bottom: 1rem;
            font-size: 1.25rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-dark);
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border-light);
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-orange);
        }
        
        .btn-profile {
            background: var(--gradient-primary);
            color: var(--white);
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-profile:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px var(--shadow-medium);
        }
        
        .btn-outline-profile {
            background: transparent;
            color: var(--primary-orange);
            border: 2px solid var(--primary-orange);
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-outline-profile:hover {
            background: var(--primary-orange);
            color: var(--white);
        }
        
        .order-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary-orange);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .order-number {
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .order-date {
            color: var(--text-medium);
            font-size: 0.9rem;
        }
        
        .order-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .badge-success { background: var(--accent-green-light); color: var(--accent-green); }
        .badge-warning { background: var(--accent-blue-light); color: var(--accent-blue); }
        .badge-info { background: var(--accent-purple-light); color: var(--accent-purple); }
        .badge-primary { background: var(--primary-orange-light); color: var(--primary-orange); }
        .badge-danger { background: var(--accent-blue-light); color: var(--text-dark); }
        
        .order-total {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary-orange);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            padding: 1.5rem;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-orange);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-medium);
            font-size: 0.9rem;
        }
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1rem;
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
        
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-medium);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--text-light);
            margin-bottom: 1rem;
        }
        
        /* Active dropdown item styling */
        .dropdown-item.active {
            background: var(--primary-orange-light) !important;
            color: var(--primary-orange) !important;
            font-weight: 600;
        }
        
        .dropdown-item.active:hover {
            background: var(--primary-orange) !important;
            color: var(--white) !important;
        }
        
        @media (max-width: 768px) {
            .profile-container {
                margin: 1rem auto;
                padding: 0 15px;
            }
            
            .profile-header {
                padding: 2rem 1rem;
            }
            
            .profile-tabs {
                flex-direction: column;
            }
            
            .tab-button {
                border-bottom: 1px solid var(--border-light);
                border-right: none;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body class="profile-page">
    <!-- ======================================================================== -->
    <!-- HEADER SECTION -->
    <!-- ======================================================================== -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <!-- Brand Logo -->
                <div class="logo">
                    <a href="index.php" aria-label="LuxeLane Homepage">
                        <img src="assets/logo.png" alt="LuxeLane" style="height: 44px; width: 140px; display: block;">
                    </a>
                </div>

                <!-- Search Bar -->
                <div class="search-bar">
                    <form id="searchForm" class="search-form" role="search">
                        <input 
                            type="text" 
                            id="searchInput" 
                            placeholder="Search products..." 
                            class="search-input"
                            aria-label="Search products"
                            autocomplete="off"
                        >
                        <button type="submit" class="search-btn" aria-label="Search">
                            <i class="fas fa-search" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>

                <!-- User Actions -->
                <div class="user-actions">
                    <!-- Wishlist -->
                    <div class="action-item">
                        <a href="wishlist.php" class="action-link" aria-label="View Wishlist">
                            <i class="far fa-heart" aria-hidden="true"></i>
                            <span class="action-text">Wishlist</span>
                            <span class="badge" id="wishlistCount" aria-label="Wishlist items count">0</span>
                        </a>
                    </div>
                    
                    <!-- Shopping Cart -->
                    <div class="action-item">
                        <a href="cart.php" class="action-link" aria-label="View Shopping Cart">
                            <i class="fas fa-shopping-cart" aria-hidden="true"></i>
                            <span class="action-text">Cart</span>
                            <span class="badge" id="cartCount" aria-label="Cart items count">0</span>
                        </a>
                    </div>

                    <!-- User Menu -->
                    <div class="action-item user-menu">
                        <div class="dropdown">
                            <button class="dropdown-toggle" aria-label="User menu" aria-expanded="false">
                                <i class="fas fa-user" aria-hidden="true"></i>
                                <span class="action-text"><?php echo htmlspecialchars($_SESSION['first_name']); ?></span>
                                <i class="fas fa-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="dropdown-menu" role="menu">
                                <a href="profile.php" class="dropdown-item active" role="menuitem">
                                    <i class="fas fa-user" aria-hidden="true"></i> Profile
                                </a>
                                <a href="orders.php" class="dropdown-item" role="menuitem">
                                    <i class="fas fa-box" aria-hidden="true"></i> Orders
                                </a>
                                <?php if (isAdmin()): ?>
                                    <a href="admin/" class="dropdown-item" role="menuitem">
                                        <i class="fas fa-cog" aria-hidden="true"></i> Admin Panel
                                    </a>
                                <?php endif; ?>
                                <div class="dropdown-divider"></div>
                                <a href="#" id="logoutBtn" class="dropdown-item" role="menuitem">
                                    <i class="fas fa-sign-out-alt" aria-hidden="true"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- ======================================================================== -->
    <!-- MAIN CONTENT -->
    <!-- ======================================================================== -->
    <main class="main-content">
        <div class="profile-container">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-avatar">
                    <i class="fas fa-user" aria-hidden="true"></i>
                </div>
                <h1 class="profile-name">
                    <?php echo htmlspecialchars($userData['first_name'] . ' ' . $userData['last_name']); ?>
                </h1>
                <p class="profile-email"><?php echo htmlspecialchars($userData['email']); ?></p>
            </div>

            <!-- Message Display -->
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>" aria-hidden="true"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Profile Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($userOrders); ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">$<?php echo number_format(array_sum(array_column($userOrders, 'total_amount')), 2); ?></div>
                    <div class="stat-label">Total Spent</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count(array_filter($userOrders, function($order) { return $order['status'] === 'delivered'; })); ?></div>
                    <div class="stat-label">Completed Orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($wishlistItems); ?></div>
                    <div class="stat-label">Wishlist Items</div>
                </div>
            </div>

            <!-- Profile Tabs -->
            <div class="profile-tabs">
                <button class="tab-button active" data-tab="profile">
                    <i class="fas fa-user" aria-hidden="true"></i> Profile Info
                </button>
                <button class="tab-button" data-tab="orders">
                    <i class="fas fa-box" aria-hidden="true"></i> Order History
                </button>
                <button class="tab-button" data-tab="security">
                    <i class="fas fa-shield-alt" aria-hidden="true"></i> Security
                </button>
                <button class="tab-button" data-tab="wishlist">
                    <i class="fas fa-heart" aria-hidden="true"></i> Wishlist
                </button>
            </div>

            <!-- Tab Contents -->
            <!-- Profile Information Tab -->
            <div class="tab-content active" id="profile-tab">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-section">
                        <h3><i class="fas fa-user" aria-hidden="true"></i> Personal Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name">First Name</label>
                                <input 
                                    type="text" 
                                    id="first_name" 
                                    name="first_name" 
                                    value="<?php echo htmlspecialchars($userData['first_name']); ?>"
                                    required
                                    autocomplete="given-name"
                                >
                            </div>
                            <div class="form-group">
                                <label for="last_name">Last Name</label>
                                <input 
                                    type="text" 
                                    id="last_name" 
                                    name="last_name" 
                                    value="<?php echo htmlspecialchars($userData['last_name']); ?>"
                                    required
                                    autocomplete="family-name"
                                >
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input 
                                type="tel" 
                                id="phone" 
                                name="phone" 
                                value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>"
                                autocomplete="tel"
                            >
                        </div>
                    </div>

                    <div class="form-section">
                        <h3><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Address Information</h3>
                        <div class="form-group">
                            <label for="address">Street Address</label>
                            <input 
                                type="text" 
                                id="address" 
                                name="address" 
                                value="<?php echo htmlspecialchars($userData['address'] ?? ''); ?>"
                                autocomplete="street-address"
                            >
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="city">City</label>
                                <input 
                                    type="text" 
                                    id="city" 
                                    name="city" 
                                    value="<?php echo htmlspecialchars($userData['city'] ?? ''); ?>"
                                    autocomplete="address-level2"
                                >
                            </div>
                            <div class="form-group">
                                <label for="state">State/Province</label>
                                <input 
                                    type="text" 
                                    id="state" 
                                    name="state" 
                                    value="<?php echo htmlspecialchars($userData['state'] ?? ''); ?>"
                                    autocomplete="address-level1"
                                >
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="zip_code">ZIP/Postal Code</label>
                                <input 
                                    type="text" 
                                    id="zip_code" 
                                    name="zip_code" 
                                    value="<?php echo htmlspecialchars($userData['zip_code'] ?? ''); ?>"
                                    autocomplete="postal-code"
                                >
                            </div>
                            <div class="form-group">
                                <label for="country">Country</label>
                                <input 
                                    type="text" 
                                    id="country" 
                                    name="country" 
                                    value="<?php echo htmlspecialchars($userData['country'] ?? ''); ?>"
                                    autocomplete="country"
                                >
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-profile">
                        <i class="fas fa-save" aria-hidden="true"></i> Update Profile
                    </button>
                </form>
            </div>

            <!-- Order History Tab -->
            <div class="tab-content" id="orders-tab">
                <h3><i class="fas fa-box" aria-hidden="true"></i> Order History</h3>
                
                <?php if (empty($userOrders)): ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-bag" aria-hidden="true"></i>
                        <h4>No orders yet</h4>
                        <p>You haven't placed any orders yet. Start shopping to see your order history here.</p>
                        <a href="products.php" class="btn-profile">Start Shopping</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($userOrders as $order): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div>
                                    <div class="order-number">Order #<?php echo htmlspecialchars($order['order_number']); ?></div>
                                    <div class="order-date"><?php echo formatDate($order['created_at']); ?></div>
                                </div>
                                <div class="order-status badge-<?php echo getStatusBadgeClass($order['status']); ?>">
                                    <i class="fas fa-<?php echo getStatusIcon($order['status']); ?>" aria-hidden="true"></i>
                                    <?php echo ucfirst($order['status']); ?>
                                </div>
                            </div>
                            <div class="order-total"><?php echo formatPrice($order['total_amount']); ?></div>
                            <div style="margin-top: 1rem;">
                                <a href="order-confirmation.php?order_id=<?php echo $order['id']; ?>" class="btn-outline-profile">
                                    View Details
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Security Tab -->
            <div class="tab-content" id="security-tab">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-section">
                        <h3><i class="fas fa-key" aria-hidden="true"></i> Change Password</h3>
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input 
                                type="password" 
                                id="current_password" 
                                name="current_password" 
                                required
                                autocomplete="current-password"
                            >
                        </div>
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input 
                                type="password" 
                                id="new_password" 
                                name="new_password" 
                                required
                                autocomplete="new-password"
                                minlength="6"
                            >
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input 
                                type="password" 
                                id="confirm_password" 
                                name="confirm_password" 
                                required
                                autocomplete="new-password"
                                minlength="6"
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn-profile">
                        <i class="fas fa-shield-alt" aria-hidden="true"></i> Change Password
                    </button>
                </form>
            </div>

            <!-- Wishlist Tab -->
            <div class="tab-content" id="wishlist-tab">
                <h3><i class="fas fa-heart" aria-hidden="true"></i> My Wishlist</h3>
                
                <?php if (empty($wishlistItems)): ?>
                    <div class="empty-state">
                        <i class="fas fa-heart" aria-hidden="true"></i>
                        <h4>Your wishlist is empty</h4>
                        <p>Save items you love to your wishlist and they'll appear here.</p>
                        <a href="products.php" class="btn-profile">Browse Products</a>
                    </div>
                <?php else: ?>
                    <div class="products-grid">
                        <?php foreach ($wishlistItems as $item): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <img 
                                        src="<?php echo htmlspecialchars($item['image'] ?: 'assets/images/placeholder.jpg'); ?>" 
                                        alt="<?php echo htmlspecialchars($item['name']); ?>"
                                        loading="lazy"
                                    >
                                    <div class="product-actions">
                                        <button 
                                            class="action-btn wishlist-btn" 
                                            data-product-id="<?php echo $item['product_id']; ?>" 
                                            title="Remove from Wishlist"
                                            aria-label="Remove <?php echo htmlspecialchars($item['name']); ?> from wishlist"
                                        >
                                            <i class="fas fa-heart" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="product-info">
                                    <h3 class="product-title">
                                        <a href="product-details.php?id=<?php echo $item['product_id']; ?>">
                                            <?php echo htmlspecialchars($item['name']); ?>
                                        </a>
                                    </h3>
                                    <div class="product-price">
                                        <span class="price-current">
                                            <?php echo formatPrice($item['discount_price'] ?: $item['price']); ?>
                                        </span>
                                        <?php if ($item['discount_price']): ?>
                                            <span class="price-original">
                                                <?php echo formatPrice($item['price']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <button 
                                        class="add-to-cart" 
                                        data-product-id="<?php echo $item['product_id']; ?>"
                                        aria-label="Add <?php echo htmlspecialchars($item['name']); ?> to cart"
                                    >
                                        Add to Cart
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- ======================================================================== -->
    <!-- FOOTER SECTION -->
    <!-- ======================================================================== -->
    <footer class="footer" role="contentinfo">
        <div class="container">
            <div class="footer-content">
                <!-- Company Info -->
                <div class="footer-section">
                    <h4>LuxeLane</h4>
                    <p>Your one-stop destination for modern furniture, fashion, and lifestyle products.</p>
                    <div class="social-links">
                        <a href="#" aria-label="Follow us on Facebook">
                            <i class="fab fa-facebook" aria-hidden="true"></i>
                        </a>
                        <a href="#" aria-label="Follow us on Twitter">
                            <i class="fab fa-twitter" aria-hidden="true"></i>
                        </a>
                        <a href="#" aria-label="Follow us on Instagram">
                            <i class="fab fa-instagram" aria-hidden="true"></i>
                        </a>
                        <a href="#" aria-label="Subscribe to our YouTube channel">
                            <i class="fab fa-youtube" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="footer-section">
                    <h5>Quick Links</h5>
                    <ul>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="blog.php">Blog</a></li>
                        <li><a href="products.php">All Products</a></li>
                    </ul>
                </div>
                
                <!-- Customer Service -->
                <div class="footer-section">
                    <h5>Customer Service</h5>
                    <ul>
                        <li><a href="orders.php">My Orders</a></li>
                        <li><a href="wishlist.php">Wishlist</a></li>
                        <li><a href="cart.php">Shopping Cart</a></li>
                        <li><a href="profile.php">My Account</a></li>
                    </ul>
                </div>
                
                <!-- Contact Information -->
                <div class="footer-section">
                    <h5>Contact Info</h5>
                    <div class="contact-info">
                        <p>
                            <i class="fas fa-phone" aria-hidden="true"></i> 
                            <a href="tel:+15551234567">+1 (555) 123-4567</a>
                        </p>
                        <p>
                            <i class="fas fa-envelope" aria-hidden="true"></i> 
                            <a href="mailto:info@luxelane.com">info@luxelane.com</a>
                        </p>
                        <p>
                            <i class="fas fa-map-marker-alt" aria-hidden="true"></i> 
                            123 Commerce St, City, State 12345
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Footer Bottom -->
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

    <!-- ======================================================================== -->
    <!-- SCRIPTS -->
    <!-- ======================================================================== -->
    <script src="assets/js/main.js"></script>
    
    <!-- Profile Page Scripts -->
    <script>
        // Tab functionality
        document.addEventListener('DOMContentLoaded', function() {
            const tabButtons = document.querySelectorAll('.tab-button');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const targetTab = this.getAttribute('data-tab');
                    
                    // Remove active class from all buttons and contents
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabContents.forEach(content => content.classList.remove('active'));
                    
                    // Add active class to clicked button and corresponding content
                    this.classList.add('active');
                    document.getElementById(targetTab + '-tab').classList.add('active');
                });
            });
            
            // Password confirmation validation
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            
            function validatePassword() {
                if (newPassword.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Passwords do not match');
                } else {
                    confirmPassword.setCustomValidity('');
                }
            }
            
            newPassword.addEventListener('change', validatePassword);
            confirmPassword.addEventListener('keyup', validatePassword);
            
            // Initialize wishlist count in header
            const headerWishlistCount = document.getElementById('wishlistCount');
            const wishlistItemsCount = document.querySelectorAll('#wishlist-tab .product-card').length;
            if (headerWishlistCount) {
                headerWishlistCount.textContent = wishlistItemsCount;
                if (wishlistItemsCount === 0) {
                    headerWishlistCount.style.display = 'none';
                } else {
                    headerWishlistCount.style.display = 'inline-block';
                }
            }
            
            // Wishlist removal functionality
            const wishlistButtons = document.querySelectorAll('.wishlist-btn');
            wishlistButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const productId = this.getAttribute('data-product-id');
                    const productCard = this.closest('.product-card');
                    
                    if (confirm('Are you sure you want to remove this item from your wishlist?')) {
                        // Show loading state
                        this.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i>';
                        this.disabled = true;
                        
                        // Send AJAX request to remove from wishlist
                        fetch('wishlist.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `action=remove_from_wishlist&product_id=${productId}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Remove the product card with animation
                                productCard.style.transition = 'all 0.3s ease';
                                productCard.style.opacity = '0';
                                productCard.style.transform = 'translateX(-100%)';
                                
                                setTimeout(() => {
                                    productCard.remove();
                                    
                                    // Update wishlist count in stats
                                    const wishlistCountElement = document.querySelector('.stat-card:last-child .stat-number');
                                    if (wishlistCountElement) {
                                        const currentCount = parseInt(wishlistCountElement.textContent);
                                        wishlistCountElement.textContent = currentCount - 1;
                                    }
                                    
                                    // Update header wishlist count
                                    const headerWishlistCount = document.getElementById('wishlistCount');
                                    if (headerWishlistCount) {
                                        const currentHeaderCount = parseInt(headerWishlistCount.textContent) || 0;
                                        const newCount = Math.max(0, currentHeaderCount - 1);
                                        headerWishlistCount.textContent = newCount;
                                        
                                        // Also update the badge visibility
                                        if (newCount === 0) {
                                            headerWishlistCount.style.display = 'none';
                                        } else {
                                            headerWishlistCount.style.display = 'inline-block';
                                        }
                                    }
                                    
                                    // Check if wishlist is now empty
                                    const remainingItems = document.querySelectorAll('#wishlist-tab .product-card');
                                    if (remainingItems.length === 0) {
                                        const wishlistTab = document.getElementById('wishlist-tab');
                                        wishlistTab.innerHTML = `
                                            <h3><i class="fas fa-heart" aria-hidden="true"></i> My Wishlist</h3>
                                            <div class="empty-state">
                                                <i class="fas fa-heart" aria-hidden="true"></i>
                                                <h4>Your wishlist is empty</h4>
                                                <p>Save items you love to your wishlist and they'll appear here.</p>
                                                <a href="products.php" class="btn-profile">Browse Products</a>
                                            </div>
                                        `;
                                    }
                                    
                                    // Show success message
                                    showToast('Item removed from wishlist', 'success');
                                }, 300);
                            } else {
                                // Reset button state
                                this.innerHTML = '<i class="fas fa-heart" aria-hidden="true"></i>';
                                this.disabled = false;
                                showToast(data.message || 'Failed to remove item from wishlist', 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            // Reset button state
                            this.innerHTML = '<i class="fas fa-heart" aria-hidden="true"></i>';
                            this.disabled = false;
                            showToast('An error occurred. Please try again.', 'error');
                        });
                    }
                });
            });
        });
        
        // Toast notification function
        function showToast(message, type = 'info') {
            const toastContainer = document.getElementById('toastContainer');
            if (!toastContainer) return;
            
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} toast-icon" aria-hidden="true"></i>
                <div class="toast-content">
                    <div class="toast-title">${type === 'success' ? 'Success' : type === 'error' ? 'Error' : 'Info'}</div>
                    <div class="toast-message">${message}</div>
                </div>
                <button class="toast-close" aria-label="Close notification">&times;</button>
            `;
            
            toastContainer.appendChild(toast);
            
            // Show toast
            setTimeout(() => toast.classList.add('show'), 100);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 5000);
            
            // Close button functionality
            toast.querySelector('.toast-close').addEventListener('click', () => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            });
        }
    </script>
</body>
</html>
