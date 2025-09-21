<?php
require_once 'config/database.php';
require_once 'classes/Cart.php';
require_once 'classes/Product.php';

// Handle AJAX requests
if (isset($_POST['action']) || isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    $cart = new Cart();
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    switch ($action) {
        case 'add_to_cart':
            // Check if user is logged in
            if (!isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Please login to add items to cart', 'require_login' => true]);
                break;
            }
            
            $productId = $_POST['product_id'] ?? null;
            $quantity = $_POST['quantity'] ?? 1;
            $userId = $_SESSION['user_id'];
            
            if ($productId) {
                $result = $cart->addToCart($productId, $quantity, $userId);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Product ID required']);
            }
            break;
            
        case 'get_cart':
            $userId = $_SESSION['user_id'];
            
            $items = $cart->getCartItems($userId);
            echo json_encode($items);
            break;
            
        case 'update_cart':
            $cartId = $_POST['cart_id'] ?? null;
            $quantity = $_POST['quantity'] ?? 1;
            $userId = $_SESSION['user_id'];
            
            if ($cartId) {
                $result = $cart->updateCartItem($cartId, $quantity, $userId);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Cart ID required']);
            }
            break;
            
        case 'remove_from_cart':
            $cartId = $_POST['cart_id'] ?? null;
            $userId = $_SESSION['user_id'];
            
            if ($cartId) {
                $result = $cart->removeFromCart($cartId, $userId);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Cart ID required']);
            }
            break;
            
        case 'clear_cart':
            $userId = $_SESSION['user_id'];
            
            $result = $cart->clearCart($userId);
            echo json_encode(['success' => $result]);
            break;
            
        case 'get_total':
            $userId = $_SESSION['user_id'];
            
            $total = $cart->getCartTotal($userId);
            echo json_encode($total);
            break;
            
        case 'get_count':
            $userId = $_SESSION['user_id'];
            
            $items = $cart->getCartItems($userId);
            $count = array_sum(array_column($items, 'quantity'));
            echo json_encode(['count' => $count]);
            break;
            
        case 'merge_cart':
            $sessionId = $_POST['session_id'] ?? session_id();
            $result = $cart->mergeSessionCart($sessionId, $_SESSION['user_id']);
            echo json_encode(['success' => $result]);
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
    exit;
}

// Check if user is logged in for page display
$isLoggedIn = isLoggedIn();

// Get cart items for display
$cart = new Cart();
if ($isLoggedIn) {
    $userId = $_SESSION['user_id'];
    $cartItems = $cart->getCartItems($userId);
    $cartTotal = $cart->getCartTotal($userId);
} else {
    $cartItems = [];
    $cartTotal = ['total' => 0, 'item_count' => 0, 'items' => []];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - LuxeLane</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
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
                        <a href="cart.php" class="action-link active">
                            <i class="fas fa-shopping-cart"></i>
                            <span class="action-text">Cart</span>
                            <span class="badge" id="cartCount"><?php echo $cartTotal['item_count']; ?></span>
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
                                    <a href="orders.php" class="dropdown-item">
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
                    <?php if (isLoggedIn()): ?>
                        <li><a href="orders.php" class="nav-link">My Orders</a></li>
                    <?php endif; ?>
                    <li><a href="blog.php" class="nav-link">Blog</a></li>
                    <li><a href="about.php" class="nav-link">About Us</a></li>
                    <li><a href="contact.php" class="nav-link">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <div class="container">
            <div class="cart-page">
                <!-- Breadcrumb -->
                <nav class="breadcrumb">
                    <a href="index.php">Home</a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Shopping Cart</span>
                </nav>

                <div class="cart-header">
                    <h1>Shopping Cart</h1>
                    <p id="cartItemCount"><?php echo $cartTotal['item_count']; ?> item(s) in your cart</p>
                </div>

                <?php if (empty($cartItems)): ?>
                    <!-- Empty Cart -->
                    <div class="empty-cart">
                        <div class="empty-cart-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <h2>Your cart is empty</h2>
                        <p>Looks like you haven't added any items to your cart yet.</p>
                        <a href="products.php" class="btn btn-primary">Start Shopping</a>
                    </div>
                <?php else: ?>
                    <!-- Cart Content -->
                    <div class="cart-content">
                        <div class="cart-items">
                            <?php foreach ($cartItems as $item): ?>
                                <div class="cart-item" data-cart-id="<?php echo $item['id']; ?>">
                                    <div class="item-image">
                                        <img src="<?php echo $item['image'] ?: 'assets/images/placeholder.jpg'; ?>" 
                                             alt="<?php echo $item['name']; ?>">
                                    </div>
                                    <div class="item-details">
                                        <h3 class="item-name">
                                            <a href="product-details.php?id=<?php echo $item['product_id']; ?>">
                                                <?php echo $item['name']; ?>
                                            </a>
                                        </h3>
                                        <div class="item-sku">SKU: <?php echo $item['sku']; ?></div>
                                        <div class="item-price">
                                            <span class="current-price"><?php echo formatPrice($item['discount_price'] ?: $item['price']); ?></span>
                                            <?php if ($item['discount_price']): ?>
                                                <span class="original-price"><?php echo formatPrice($item['price']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="item-stock">
                                            <?php if ($item['stock_quantity'] > 0): ?>
                                                <span class="in-stock">In Stock (<?php echo $item['stock_quantity']; ?> available)</span>
                                            <?php else: ?>
                                                <span class="out-of-stock">Out of Stock</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="item-quantity">
                                        <label>Quantity:</label>
                                        <div class="quantity-controls">
                                            <button class="quantity-btn minus" data-cart-id="<?php echo $item['id']; ?>">
                                                <i class="fas fa-minus"></i>
                                            </button>
                                            <input type="number" class="quantity-input" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   min="1" max="<?php echo $item['stock_quantity']; ?>"
                                                   data-cart-id="<?php echo $item['id']; ?>">
                                            <button class="quantity-btn plus" data-cart-id="<?php echo $item['id']; ?>">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="item-total">
                                        <span class="total-price">
                                            <?php 
                                            $itemPrice = $item['discount_price'] ?: $item['price'];
                                            echo formatPrice($itemPrice * $item['quantity']); 
                                            ?>
                                        </span>
                                    </div>
                                    <div class="item-actions">
                                        <button class="remove-btn" data-cart-id="<?php echo $item['id']; ?>" title="Remove from cart">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="cart-summary">
                            <div class="summary-card">
                                <h3>Order Summary</h3>
                                <div class="summary-row">
                                    <span>Subtotal (<?php echo $cartTotal['item_count']; ?> items):</span>
                                    <span id="subtotal"><?php echo formatPrice($cartTotal['total']); ?></span>
                                </div>
                                <div class="summary-row">
                                    <span>Shipping:</span>
                                    <span id="shipping">Free</span>
                                </div>
                                <div class="summary-row">
                                    <span>Tax:</span>
                                    <span id="tax">$0.00</span>
                                </div>
                                <div class="summary-divider"></div>
                                <div class="summary-row total">
                                    <span>Total:</span>
                                    <span id="total"><?php echo formatPrice($cartTotal['total']); ?></span>
                                </div>
                                
                                <div class="checkout-actions">
                                    <a href="checkout.php" class="btn btn-primary btn-full">Proceed to Checkout</a>
                                    <button class="btn btn-outline btn-full" id="clearCartBtn">Clear Cart</button>
                                </div>
                                
                                <div class="continue-shopping">
                                    <a href="products.php" class="continue-link">
                                        <i class="fas fa-arrow-left"></i>
                                        Continue Shopping
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Login</h2>
                <button class="modal-close">&times;</button>
            </div>
            <form id="loginForm" class="auth-form">
                <div class="form-group">
                    <label for="loginEmail">Email</label>
                    <input type="email" id="loginEmail" name="email" required>
                </div>
                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <input type="password" id="loginPassword" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-full">Login</button>
                <p class="auth-switch">
                    Don't have an account? 
                    <a href="#" id="switchToRegister">Register here</a>
                </p>
            </form>
        </div>
    </div>

    <!-- Register Modal -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Register</h2>
                <button class="modal-close">&times;</button>
            </div>
            <form id="registerForm" class="auth-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="registerFirstName">First Name</label>
                        <input type="text" id="registerFirstName" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="registerLastName">Last Name</label>
                        <input type="text" id="registerLastName" name="last_name" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="registerUsername">Username</label>
                    <input type="text" id="registerUsername" name="username" required>
                </div>
                <div class="form-group">
                    <label for="registerEmail">Email</label>
                    <input type="email" id="registerEmail" name="email" required>
                </div>
                <div class="form-group">
                    <label for="registerPassword">Password</label>
                    <input type="password" id="registerPassword" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label for="registerPhone">Phone (Optional)</label>
                    <input type="tel" id="registerPhone" name="phone">
                </div>
                <button type="submit" class="btn btn-primary btn-full">Register</button>
                <p class="auth-switch">
                    Already have an account? 
                    <a href="#" id="switchToLogin">Login here</a>
                </p>
            </form>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="toast-container"></div>

    <!-- Loading Spinner -->
    <div id="loadingSpinner" class="loading-spinner">
        <div class="spinner"></div>
    </div>

    <style>
        .cart-page {
            padding: 2rem 0;
        }
        
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            color: #666;
        }
        
        .breadcrumb a {
            color: #667eea;
        }
        
        .cart-header {
            margin-bottom: 2rem;
        }
        
        .cart-header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .cart-header p {
            color: #666;
        }
        
        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        .empty-cart-icon {
            font-size: 4rem;
            color: #ccc;
            margin-bottom: 1rem;
        }
        
        .empty-cart h2 {
            margin-bottom: 0.5rem;
        }
        
        .empty-cart p {
            color: #666;
            margin-bottom: 2rem;
        }
        
        .cart-content {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
        }
        
        .cart-items {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto auto auto;
            gap: 1rem;
            padding: 1.5rem;
            border-bottom: 1px solid #e1e5e9;
            align-items: center;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 100px;
            height: 100px;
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
        
        .item-name {
            margin-bottom: 0.5rem;
        }
        
        .item-name a {
            color: #333;
            text-decoration: none;
        }
        
        .item-name a:hover {
            color: #667eea;
        }
        
        .item-sku {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .item-price {
            margin-bottom: 0.5rem;
        }
        
        .current-price {
            font-weight: 600;
            color: #333;
        }
        
        .original-price {
            text-decoration: line-through;
            color: #999;
            margin-left: 0.5rem;
        }
        
        .item-stock {
            font-size: 0.9rem;
        }
        
        .in-stock {
            color: #10b981;
        }
        
        .out-of-stock {
            color: #ef4444;
        }
        
        .item-quantity {
            text-align: center;
        }
        
        .item-quantity label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            color: #666;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .quantity-btn {
            width: 32px;
            height: 32px;
            border: none;
            background: #f8f9fa;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s ease;
        }
        
        .quantity-btn:hover {
            background: #e9ecef;
        }
        
        .quantity-input {
            width: 60px;
            height: 32px;
            border: none;
            text-align: center;
            font-weight: 500;
        }
        
        .item-total {
            text-align: right;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .item-actions {
            text-align: center;
        }
        
        .remove-btn {
            width: 40px;
            height: 40px;
            border: none;
            background: #fee2e2;
            color: #dc2626;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .remove-btn:hover {
            background: #fecaca;
        }
        
        .cart-summary {
            position: sticky;
            top: 2rem;
        }
        
        .summary-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
        }
        
        .summary-card h3 {
            margin-bottom: 1rem;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
        }
        
        .summary-row.total {
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .summary-divider {
            height: 1px;
            background: #e1e5e9;
            margin: 1rem 0;
        }
        
        .checkout-actions {
            margin-top: 1.5rem;
        }
        
        .checkout-actions .btn {
            margin-bottom: 0.75rem;
        }
        
        .continue-shopping {
            text-align: center;
            margin-top: 1rem;
        }
        
        .continue-link {
            color: #667eea;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .continue-link:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .cart-content {
                grid-template-columns: 1fr;
            }
            
            .cart-item {
                grid-template-columns: 80px 1fr;
                gap: 1rem;
            }
            
            .item-quantity,
            .item-total,
            .item-actions {
                grid-column: 1 / -1;
                margin-top: 1rem;
            }
            
            .item-quantity {
                text-align: left;
            }
            
            .item-total {
                text-align: left;
            }
            
            .item-actions {
                text-align: right;
            }
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }

        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid #e1e5e9;
        }

        .modal-header h2 {
            margin: 0;
            color: #333;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: #f5f5f5;
            color: #333;
        }

        /* Auth Form Styles */
        .auth-form {
            padding: 1.5rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-full {
            width: 100%;
            margin-top: 1rem;
        }

        .auth-switch {
            text-align: center;
            margin-top: 1rem;
            color: #666;
        }

        .auth-switch a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }

        .auth-switch a:hover {
            text-decoration: underline;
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
            background: white;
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
            border-left: 4px solid #667eea;
        }

        .toast.show {
            transform: translateX(0);
            opacity: 1;
        }

        .toast.success {
            border-left-color: #10b981;
        }

        .toast.error {
            border-left-color: #ef4444;
        }

        .toast.warning {
            border-left-color: #f59e0b;
        }

        .toast-icon {
            font-size: 1.25rem;
            flex-shrink: 0;
        }

        .toast.success .toast-icon {
            color: #10b981;
        }

        .toast.error .toast-icon {
            color: #ef4444;
        }

        .toast.warning .toast-icon {
            color: #f59e0b;
        }

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.25rem;
        }

        .toast-message {
            color: #666;
            font-size: 0.9rem;
        }

        .toast-close {
            background: none;
            border: none;
            font-size: 1.25rem;
            cursor: pointer;
            color: #999;
            padding: 0;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toast-close:hover {
            color: #666;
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
            border: 4px solid #e1e5e9;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive Modal */
        @media (max-width: 768px) {
            .modal-content {
                width: 95%;
                margin: 1rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .toast-container {
                left: 10px;
                right: 10px;
                top: 10px;
            }

            .toast {
                min-width: auto;
                max-width: none;
            }
        }
    </style>

    <script src="assets/js/main.js"></script>
    <script>
        // Cart-specific JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            // Check if user is logged in, if not show login modal
            <?php if (!$isLoggedIn): ?>
                showToast('warning', 'Login Required', 'Please login to view your cart');
                openModal('loginModal');
            <?php endif; ?>
            // Quantity controls
            document.addEventListener('click', async (e) => {
                if (e.target.closest('.quantity-btn')) {
                    const btn = e.target.closest('.quantity-btn');
                    const cartId = btn.dataset.cartId;
                    const input = document.querySelector(`input[data-cart-id="${cartId}"]`);
                    const isPlus = btn.classList.contains('plus');
                    
                    let newQuantity = parseInt(input.value);
                    if (isPlus) {
                        newQuantity++;
                    } else {
                        newQuantity = Math.max(1, newQuantity - 1);
                    }
                    
                    await updateCartItem(cartId, newQuantity);
                }
            });
            
            // Quantity input change
            document.addEventListener('change', async (e) => {
                if (e.target.classList.contains('quantity-input')) {
                    const cartId = e.target.dataset.cartId;
                    const quantity = parseInt(e.target.value);
                    await updateCartItem(cartId, quantity);
                }
            });
            
            // Remove item
            document.addEventListener('click', async (e) => {
                if (e.target.closest('.remove-btn')) {
                    const btn = e.target.closest('.remove-btn');
                    const cartId = btn.dataset.cartId;
                    await removeCartItem(cartId);
                }
            });
            
            // Clear cart
            document.getElementById('clearCartBtn')?.addEventListener('click', async () => {
                if (confirm('Are you sure you want to clear your cart?')) {
                    await clearCart();
                }
            });
        });
        
        async function updateCartItem(cartId, quantity) {
            showLoading(true);
            
            try {
                const formData = new FormData();
                formData.append('action', 'update_cart');
                formData.append('cart_id', cartId);
                formData.append('quantity', quantity);
                formData.append('session_id', getSessionId());
                
                const response = await fetch('cart.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Update the page
                    window.location.reload();
                } else {
                    showToast('error', 'Error', result.message);
                }
            } catch (error) {
                showToast('error', 'Error', 'Something went wrong. Please try again.');
            } finally {
                showLoading(false);
            }
        }
        
        async function removeCartItem(cartId) {
            showLoading(true);
            
            try {
                const formData = new FormData();
                formData.append('action', 'remove_from_cart');
                formData.append('cart_id', cartId);
                formData.append('session_id', getSessionId());
                
                const response = await fetch('cart.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('success', 'Removed', 'Item removed from cart');
                    // Remove the item from DOM
                    const item = document.querySelector(`[data-cart-id="${cartId}"]`);
                    if (item) {
                        item.remove();
                    }
                    // Update cart count
                    updateCartCount();
                } else {
                    showToast('error', 'Error', result.message);
                }
            } catch (error) {
                showToast('error', 'Error', 'Something went wrong. Please try again.');
            } finally {
                showLoading(false);
            }
        }
        
        async function clearCart() {
            showLoading(true);
            
            try {
                const formData = new FormData();
                formData.append('action', 'clear_cart');
                formData.append('session_id', getSessionId());
                
                const response = await fetch('cart.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('success', 'Cart Cleared', 'Your cart has been cleared');
                    window.location.reload();
                } else {
                    showToast('error', 'Error', 'Failed to clear cart');
                }
            } catch (error) {
                showToast('error', 'Error', 'Something went wrong. Please try again.');
            } finally {
                showLoading(false);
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
