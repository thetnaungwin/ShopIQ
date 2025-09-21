<?php
require_once 'config/database.php';
require_once 'classes/Cart.php';

// Handle AJAX requests
if (isset($_POST['action']) || isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Please login first']);
        exit;
    }

    $wishlist = new Wishlist();
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $userId = $_SESSION['user_id'];

    switch ($action) {
        case 'add_to_wishlist':
            $productId = $_POST['product_id'] ?? null;
            
            if ($productId) {
                $result = $wishlist->addToWishlist($userId, $productId);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Product ID required']);
            }
            break;
            
        case 'remove_from_wishlist':
            $productId = $_POST['product_id'] ?? null;
            
            if ($productId) {
                $result = $wishlist->removeFromWishlist($userId, $productId);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Product ID required']);
            }
            break;
            
        case 'toggle_wishlist':
            $productId = $_POST['product_id'] ?? null;
            
            if ($productId) {
                $inWishlist = $wishlist->isInWishlist($userId, $productId);
                
                if ($inWishlist) {
                    $result = $wishlist->removeFromWishlist($userId, $productId);
                    $result['in_wishlist'] = false;
                } else {
                    $result = $wishlist->addToWishlist($userId, $productId);
                    $result['in_wishlist'] = true;
                }
                
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Product ID required']);
            }
            break;
            
        case 'get_wishlist':
            $items = $wishlist->getWishlistItems($userId);
            echo json_encode($items);
            break;
            
        case 'get_count':
            $items = $wishlist->getWishlistItems($userId);
            echo json_encode(['count' => count($items)]);
            break;
            
        case 'check_wishlist':
            $productId = $_GET['product_id'] ?? null;
            
            if ($productId) {
                $inWishlist = $wishlist->isInWishlist($userId, $productId);
                echo json_encode(['in_wishlist' => $inWishlist]);
            } else {
                echo json_encode(['error' => 'Product ID required']);
            }
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
    exit;
}

// Check if user is logged in for page display
$isLoggedIn = isLoggedIn();

// Get wishlist items for display
$wishlist = new Wishlist();
if ($isLoggedIn) {
    $userId = $_SESSION['user_id'];
    $wishlistItems = $wishlist->getWishlistItems($userId);
} else {
    $wishlistItems = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - LuxeLane</title>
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
                        <a href="wishlist.php" class="action-link active">
                            <i class="fas fa-heart"></i>
                            <span class="action-text">Wishlist</span>
                            <span class="badge" id="wishlistCount"><?php echo count($wishlistItems); ?></span>
                        </a>
                    </div>
                    <div class="action-item">
                        <a href="cart.php" class="action-link">
                            <i class="fas fa-shopping-cart"></i>
                            <span class="action-text">Cart</span>
                            <span class="badge" id="cartCount">0</span>
                        </a>
                    </div>
                    <?php if ($isLoggedIn): ?>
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
            <div class="wishlist-page">
                <!-- Breadcrumb -->
                <nav class="breadcrumb">
                    <a href="index.php">Home</a>
                    <i class="fas fa-chevron-right"></i>
                    <span>My Wishlist</span>
                </nav>

                <div class="wishlist-header">
                    <h1>My Wishlist</h1>
                    <p id="wishlistItemCount"><?php echo count($wishlistItems); ?> item(s) in your wishlist</p>
                </div>

                <?php if (empty($wishlistItems)): ?>
                    <!-- Empty Wishlist -->
                    <div class="empty-wishlist">
                        <div class="empty-wishlist-icon">
                            <i class="far fa-heart"></i>
                        </div>
                        <h2>Your wishlist is empty</h2>
                        <p>Save items you love by clicking the heart icon on any product.</p>
                        <a href="products.php" class="btn btn-primary">Start Shopping</a>
                    </div>
                <?php else: ?>
                    <!-- Wishlist Content -->
                    <div class="wishlist-content">
                        <div class="wishlist-actions">
                            <button class="btn btn-outline" id="clearWishlistBtn">
                                <i class="fas fa-trash"></i>
                                Clear Wishlist
                            </button>
                        </div>

                        <div class="wishlist-grid">
                            <?php foreach ($wishlistItems as $item): ?>
                                <div class="wishlist-item" data-product-id="<?php echo $item['product_id']; ?>">
                                    <div class="item-image">
                                        <img src="<?php echo $item['image'] ?: 'assets/images/placeholder.jpg'; ?>" 
                                             alt="<?php echo $item['name']; ?>">
                                        <div class="item-actions">
                                            <button class="action-btn wishlist-btn active" 
                                                    data-product-id="<?php echo $item['product_id']; ?>" 
                                                    title="Remove from wishlist">
                                                <i class="fas fa-heart"></i>
                                            </button>
                                            <button class="action-btn quick-view-btn" 
                                                    data-product-id="<?php echo $item['product_id']; ?>" 
                                                    title="Quick view">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="item-info">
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
                                        <div class="item-actions-bottom">
                                            <button class="btn btn-primary add-to-cart" 
                                                    data-product-id="<?php echo $item['product_id']; ?>">
                                                <i class="fas fa-shopping-cart"></i>
                                                Add to Cart
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Toast Container -->
    <div id="toastContainer" class="toast-container"></div>

    <!-- Loading Spinner -->
    <div id="loadingSpinner" class="loading-spinner">
        <div class="spinner"></div>
    </div>

    <style>
        .wishlist-page {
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
        
        .wishlist-header {
            margin-bottom: 2rem;
        }
        
        .wishlist-header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .wishlist-header p {
            color: #666;
        }
        
        .empty-wishlist {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        .empty-wishlist-icon {
            font-size: 4rem;
            color: #ccc;
            margin-bottom: 1rem;
        }
        
        .empty-wishlist h2 {
            margin-bottom: 0.5rem;
        }
        
        .empty-wishlist p {
            color: #666;
            margin-bottom: 2rem;
        }
        
        .wishlist-content {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 2rem;
        }
        
        .wishlist-actions {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
        }
        
        .wishlist-item {
            border: 1px solid #e1e5e9;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            background: white;
        }
        
        .wishlist-item:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        
        .item-image {
            position: relative;
            width: 100%;
            height: 200px;
            overflow: hidden;
        }
        
        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .wishlist-item:hover .item-image img {
            transform: scale(1.05);
        }
        
        .item-actions {
            position: absolute;
            top: 1rem;
            right: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .wishlist-item:hover .item-actions {
            opacity: 1;
        }
        
        .action-btn {
            width: 40px;
            height: 40px;
            border: none;
            border-radius: 50%;
            background: white;
            color: #666;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .action-btn:hover {
            background: #667eea;
            color: white;
            transform: scale(1.1);
        }
        
        .wishlist-btn.active {
            background: #ef4444;
            color: white;
        }
        
        .wishlist-btn.active:hover {
            background: #dc2626;
        }
        
        .item-info {
            padding: 1.5rem;
        }
        
        .item-name {
            margin-bottom: 0.5rem;
        }
        
        .item-name a {
            color: #333;
            text-decoration: none;
            font-weight: 500;
        }
        
        .item-name a:hover {
            color: #667eea;
        }
        
        .item-sku {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.75rem;
        }
        
        .item-price {
            margin-bottom: 1rem;
        }
        
        .current-price {
            font-weight: 600;
            color: #333;
            font-size: 1.1rem;
        }
        
        .original-price {
            text-decoration: line-through;
            color: #999;
            margin-left: 0.5rem;
            font-size: 0.9rem;
        }
        
        .item-actions-bottom {
            display: flex;
            gap: 0.5rem;
        }
        
        .add-to-cart {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .wishlist-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 1.5rem;
            }
            
            .wishlist-content {
                padding: 1.5rem;
            }
            
            .item-actions {
                opacity: 1;
            }
        }
        
        @media (max-width: 480px) {
            .wishlist-grid {
                grid-template-columns: 1fr;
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

        /* Responsive Modal */
        @media (max-width: 768px) {
            .modal-content {
                width: 95%;
                margin: 1rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <script src="assets/js/main.js"></script>
    <script>
        // Set user data for JavaScript
        <?php if ($isLoggedIn): ?>
            window.user = {
                id: <?php echo $_SESSION['user_id']; ?>,
                first_name: '<?php echo addslashes($_SESSION['first_name']); ?>',
                last_name: '<?php echo addslashes($_SESSION['last_name']); ?>',
                email: '<?php echo addslashes($_SESSION['email']); ?>',
                role: '<?php echo addslashes($_SESSION['user_role']); ?>'
            };
            document.body.classList.add('logged-in');
        <?php endif; ?>
        
        // Wishlist-specific JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            // Check if user is logged in, if not show login modal
            <?php if (!$isLoggedIn): ?>
                showToast('warning', 'Login Required', 'Please login to view your wishlist');
                openModal('loginModal');
            <?php endif; ?>
            
            // Remove from wishlist
            document.addEventListener('click', async (e) => {
                if (e.target.closest('.wishlist-btn')) {
                    const btn = e.target.closest('.wishlist-btn');
                    const productId = btn.dataset.productId;
                    await removeFromWishlist(productId);
                }
            });
            
            // Add to cart from wishlist
            document.addEventListener('click', async (e) => {
                if (e.target.closest('.add-to-cart')) {
                    const btn = e.target.closest('.add-to-cart');
                    const productId = btn.dataset.productId;
                    await addToCartFromWishlist(productId);
                }
            });
            
            // Clear wishlist
            document.getElementById('clearWishlistBtn')?.addEventListener('click', async () => {
                if (confirm('Are you sure you want to clear your wishlist?')) {
                    await clearWishlist();
                }
            });
        });
        
        async function removeFromWishlist(productId) {
            showLoading(true);
            
            try {
                const formData = new FormData();
                formData.append('action', 'remove_from_wishlist');
                formData.append('product_id', productId);
                
                const response = await fetch('wishlist.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('success', 'Removed', 'Item removed from wishlist');
                    // Remove the item from DOM
                    const item = document.querySelector(`[data-product-id="${productId}"]`);
                    if (item) {
                        item.remove();
                    }
                    // Update wishlist count
                    updateWishlistCount();
                    updateWishlistItemCount();
                } else {
                    showToast('error', 'Error', result.message);
                }
            } catch (error) {
                showToast('error', 'Error', 'Something went wrong. Please try again.');
            } finally {
                showLoading(false);
            }
        }
        
        async function addToCartFromWishlist(productId) {
            showLoading(true);
            
            try {
                const formData = new FormData();
                formData.append('action', 'add_to_cart');
                formData.append('product_id', productId);
                formData.append('quantity', 1);
                formData.append('session_id', getSessionId());
                
                const response = await fetch('cart.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('success', 'Added to Cart', 'Item added to your cart successfully!');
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
        
        async function clearWishlist() {
            showLoading(true);
            
            try {
                const items = document.querySelectorAll('.wishlist-item');
                const productIds = Array.from(items).map(item => item.dataset.productId);
                
                for (const productId of productIds) {
                    const formData = new FormData();
                    formData.append('action', 'remove_from_wishlist');
                    formData.append('product_id', productId);
                    
                    await fetch('wishlist.php', {
                        method: 'POST',
                        body: formData
                    });
                }
                
                showToast('success', 'Wishlist Cleared', 'Your wishlist has been cleared');
                window.location.reload();
            } catch (error) {
                showToast('error', 'Error', 'Something went wrong. Please try again.');
            } finally {
                showLoading(false);
            }
        }
        
        function updateWishlistItemCount() {
            const items = document.querySelectorAll('.wishlist-item');
            const count = items.length;
            const countElement = document.getElementById('wishlistItemCount');
            if (countElement) {
                countElement.textContent = `${count} item(s) in your wishlist`;
            }
        }
    </script>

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
