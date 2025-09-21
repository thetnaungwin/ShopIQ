<?php
/**
 * LuxeLane Homepage
 * 
 * Modern eCommerce store homepage featuring:
 * - Hero slider with promotional content
 * - Featured products showcase
 * - Category browsing with images
 * - Newsletter subscription
 * - User authentication modals
 * 
 * @author LuxeLane Team
 * @version 1.0.0
 */

// ============================================================================
// CONFIGURATION & DEPENDENCIES
// ============================================================================

require_once 'config/database.php';
require_once 'classes/Product.php';
require_once 'classes/Category.php';

// ============================================================================
// DATA INITIALIZATION
// ============================================================================

// Initialize class instances
$product = new Product();
$category = new Category();

// Fetch homepage data
$featuredProducts = $product->getFeaturedProducts(8);
$categories = $category->getAllCategories();

// Handle logout success messages
$logoutMessage = '';
$adminLogoutMessage = '';

if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $logoutMessage = 'You have been successfully logged out.';
}

if (isset($_GET['admin_logout']) && $_GET['admin_logout'] === 'success') {
    $adminLogoutMessage = 'You have been successfully logged out from the admin panel.';
}

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================

/**
 * Get Font Awesome icon for category
 * 
 * @param string $categoryName The name of the category
 * @return string Font Awesome icon class name
 */
function getCategoryIcon($categoryName) {
    $icons = [
        'Furniture' => 'couch',
        'Clothing' => 'tshirt',
        'Shoes' => 'shoe-prints',
        'Accessories' => 'bag',
        'Electronics' => 'laptop',
        'Men\'s Clothing' => 'male',
        'Women\'s Clothing' => 'female',
        'Backpacks' => 'backpack',
        'Hats' => 'hat-cowboy',
        'Jewelry' => 'gem'
    ];
    
    return $icons[$categoryName] ?? 'tag';
}

/**
 * Get CSS gradient for category background
 * 
 * @param string $categoryName The name of the category
 * @return string CSS linear-gradient value
 */
function getCategoryGradient($categoryName) {
    $gradients = [
        'Furniture' => 'linear-gradient(135deg, #8B4513 0%, #D2691E 100%)',
        'Clothing' => 'linear-gradient(135deg, #FF6B6B 0%, #FF8E8E 100%)',
        'Shoes' => 'linear-gradient(135deg, #4ECDC4 0%, #44A08D 100%)',
        'Accessories' => 'linear-gradient(135deg, #9B59B6 0%, #8E44AD 100%)',
        'Electronics' => 'linear-gradient(135deg, #3498DB 0%, #2980B9 100%)',
        'Men\'s Clothing' => 'linear-gradient(135deg, #34495E 0%, #2C3E50 100%)',
        'Women\'s Clothing' => 'linear-gradient(135deg, #E91E63 0%, #C2185B 100%)',
        'Backpacks' => 'linear-gradient(135deg, #FF9800 0%, #F57C00 100%)',
        'Hats' => 'linear-gradient(135deg, #795548 0%, #5D4037 100%)',
        'Jewelry' => 'linear-gradient(135deg, #FFD700 0%, #FFA000 100%)'
    ];
    
    return $gradients[$categoryName] ?? 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="LuxeLane - Your premium destination for modern furniture, fashion, and lifestyle products. Discover curated collections and exclusive deals.">
    <meta name="keywords" content="furniture, clothing, shoes, accessories, modern, luxury, ecommerce">
    <meta name="author" content="LuxeLane">
    
    <title>LuxeLane - Modern eCommerce Store</title>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
</head>
<body>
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
                        <?php if (isLoggedIn()): ?>
                            <div class="dropdown">
                                <button class="dropdown-toggle" aria-label="User menu" aria-expanded="false">
                                    <i class="fas fa-user" aria-hidden="true"></i>
                                    <span class="action-text"><?php echo htmlspecialchars($_SESSION['first_name']); ?></span>
                                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                                </button>
                                <div class="dropdown-menu" role="menu">
                                    <a href="profile.php" class="dropdown-item" role="menuitem">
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
        </div>
    </header>

    <!-- ======================================================================== -->
    <!-- NAVIGATION SECTION -->
    <!-- ======================================================================== -->
    <nav class="navigation" role="navigation" aria-label="Main navigation">
        <div class="container">
            <div class="nav-content">

                <!-- Main Navigation Links -->
                <ul class="nav-menu" role="menubar">
                    <li role="none"><a href="index.php" class="nav-link" role="menuitem">Home</a></li>
                    <li role="none" class="nav-dropdown">
                        <a href="products.php" class="nav-link dropdown-toggle" role="menuitem">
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
                    <li role="none"><a href="blog.php" class="nav-link" role="menuitem">Blog</a></li>
                    <li role="none"><a href="about.php" class="nav-link" role="menuitem">About Us</a></li>
                    <li role="none"><a href="contact.php" class="nav-link" role="menuitem">Contact</a></li>
                </ul>

                <!-- Mobile Menu Toggle -->
                <button class="mobile-menu-toggle" aria-label="Toggle mobile menu" aria-expanded="false">
                    <i class="fas fa-bars" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </nav>

    <!-- ======================================================================== -->
    <!-- MAIN CONTENT -->
    <!-- ======================================================================== -->
    <main class="main-content">
        <!-- Logout Success Messages -->
        <?php if (!empty($logoutMessage)): ?>
        <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 15px; margin: 20px 0; border: 1px solid #c3e6cb; border-radius: 5px; text-align: center;">
            <i class="fas fa-check-circle" style="margin-right: 8px;"></i>
            <?php echo htmlspecialchars($logoutMessage); ?>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($adminLogoutMessage)): ?>
        <div class="alert alert-info" style="background: #d1ecf1; color: #0c5460; padding: 15px; margin: 20px 0; border: 1px solid #bee5eb; border-radius: 5px; text-align: center;">
            <i class="fas fa-user-shield" style="margin-right: 8px;"></i>
            <?php echo htmlspecialchars($adminLogoutMessage); ?>
        </div>
        <?php endif; ?>
        
        <!-- Hero Slider Section -->
        <section class="hero" aria-label="Featured promotions">
            <div class="hero-slider">
                <!-- Slide 1: Furniture -->
                <div class="hero-slide active" role="img" aria-label="Modern Furniture Collection" 
                     style="background-image: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), url('https://images.unsplash.com/photo-1586023492125-27b2c045efd7?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2016&q=80');">
                    <div class="hero-content">
                        <div class="container">
                            <div class="hero-text">
                                <h2>Modern Furniture Collection</h2>
                                <p>Transform your space with our curated selection of contemporary furniture</p>
                                <a href="products.php?category=1" class="btn btn-primary btn-lg" aria-label="Shop Furniture">
                                    Shop Now
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Slide 2: Fashion -->
                <div class="hero-slide" role="img" aria-label="Fashion Forward Collection"
                     style="background-image: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), url('https://images.unsplash.com/photo-1441986300917-64674bd600d8?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');">
                    <div class="hero-content">
                        <div class="container">
                            <div class="hero-text">
                                <h2>Fashion Forward</h2>
                                <p>Discover the latest trends in men's and women's clothing</p>
                                <a href="products.php?category=2" class="btn btn-primary btn-lg" aria-label="Shop Clothing">
                                    Shop Now
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Slide 3: Electronics -->
                <div class="hero-slide" role="img" aria-label="Electronics Collection"
                     style="background-image: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), url('https://images.unsplash.com/photo-1498049794561-7780e7231661?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');">
                    <div class="hero-content">
                        <div class="container">
                            <div class="hero-text">
                                <h2>Latest Electronics</h2>
                                <p>Cutting-edge technology and innovative gadgets for modern living</p>
                                <a href="products.php?category=5" class="btn btn-primary btn-lg" aria-label="Shop Electronics">
                                    Shop Now
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Slide 4: Accessories -->
                <div class="hero-slide" role="img" aria-label="Accessories Collection"
                     style="background-image: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), url('https://images.unsplash.com/photo-1553062407-98eeb64c6a62?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');">
                    <div class="hero-content">
                        <div class="container">
                            <div class="hero-text">
                                <h2>Premium Accessories</h2>
                                <p>Complete your look with our exclusive collection of accessories</p>
                                <a href="products.php?category=4" class="btn btn-primary btn-lg" aria-label="Shop Accessories">
                                    Shop Now
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Hero Controls -->
            <div class="hero-controls">
                <button class="hero-prev" aria-label="Previous slide">
                    <i class="fas fa-chevron-left" aria-hidden="true"></i>
                </button>
                <button class="hero-next" aria-label="Next slide">
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
            
            <!-- Hero Indicators -->
            <div class="hero-indicators" role="tablist" aria-label="Slide indicators">
                <span class="indicator active" data-slide="0" role="tab" aria-selected="true" aria-label="Slide 1"></span>
                <span class="indicator" data-slide="1" role="tab" aria-selected="false" aria-label="Slide 2"></span>
                <span class="indicator" data-slide="2" role="tab" aria-selected="false" aria-label="Slide 3"></span>
                <span class="indicator" data-slide="3" role="tab" aria-selected="false" aria-label="Slide 4"></span>
            </div>
        </section>

        <!-- Featured Products Section -->
        <section class="featured-products" aria-labelledby="featured-products-heading">
            <div class="container">
                <div class="section-header">
                    <h2 id="featured-products-heading">Featured Products</h2>
                    <p>Discover our handpicked selection of premium products</p>
                </div>
                
                <div class="products-grid" id="featuredProducts" role="grid" aria-label="Featured products">
                    <?php foreach ($featuredProducts as $product): ?>
                        <div class="product-card fade-in" role="gridcell">
                            <div class="product-image">
                                <img 
                                    src="<?php echo htmlspecialchars($product['primary_image'] ?: 'assets/images/placeholder.jpg'); ?>" 
                                    alt="<?php echo htmlspecialchars($product['name']); ?>"
                                    loading="lazy"
                                >
                                <?php if ($product['discount_price']): ?>
                                    <div class="product-badge" aria-label="Discount">
                                        -<?php echo calculateDiscount($product['price'], $product['discount_price']); ?>%
                                    </div>
                                <?php endif; ?>
                                <div class="product-actions">
                                    <button 
                                        class="action-btn wishlist-btn" 
                                        data-product-id="<?php echo $product['id']; ?>" 
                                        title="Add to Wishlist"
                                        aria-label="Add <?php echo htmlspecialchars($product['name']); ?> to wishlist"
                                    >
                                        <i class="far fa-heart" aria-hidden="true"></i>
                                    </button>
                                    <a 
                                        href="product-details.php?id=<?php echo $product['id']; ?>"
                                        class="action-btn" 
                                        title="Quick View"
                                        aria-label="Quick view of <?php echo htmlspecialchars($product['name']); ?>"
                                    >
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="product-info">
                                <div class="product-category">
                                    <?php echo htmlspecialchars($product['category_name'] ?: 'Uncategorized'); ?>
                                </div>
                                <h3 class="product-title">
                                    <a href="product-details.php?id=<?php echo $product['id']; ?>">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </a>
                                </h3>
                                <div class="product-price">
                                    <span class="price-current">
                                        <?php echo formatPrice($product['discount_price'] ?: $product['price']); ?>
                                    </span>
                                    <?php if ($product['discount_price']): ?>
                                        <span class="price-original">
                                            <?php echo formatPrice($product['price']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="product-rating" aria-label="Product rating">
                                    <div class="stars" aria-hidden="true">★★★★★</div>
                                    <span class="rating-text">(4.5)</span>
                                </div>
                                <button 
                                    class="add-to-cart" 
                                    data-product-id="<?php echo $product['id']; ?>"
                                    aria-label="Add <?php echo htmlspecialchars($product['name']); ?> to cart"
                                >
                                    Add to Cart
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="section-footer">
                    <a href="products.php" class="btn btn-outline" aria-label="View all products">
                        View All Products
                    </a>
                </div>
            </div>
        </section>

        <!-- Categories Section -->
        <section class="categories-section" aria-labelledby="categories-heading">
            <div class="container">
                <div class="section-header">
                    <h2 id="categories-heading">Shop by Category</h2>
                    <p>Find exactly what you're looking for</p>
                </div>
                
                <div class="categories-grid" id="categoriesGrid" role="grid" aria-label="Product categories">
                    <?php foreach ($categories as $category): ?>
                        <div class="category-card fade-in" role="gridcell">
                            <div 
                                class="category-image" 
                                style="background: <?php echo getCategoryGradient($category['name']); ?>"
                            >
                                <?php if (!empty($category['image'])): ?>
                                    <img 
                                        src="<?php echo htmlspecialchars($category['image']); ?>"
                                        alt="<?php echo htmlspecialchars($category['name']); ?>"
                                        class="category-img"
                                        width="600" 
                                        height="400"
                                        loading="lazy"
                                    >
                                <?php else: ?>
                                    <i 
                                        class="fas fa-<?php echo getCategoryIcon($category['name']); ?>" 
                                        aria-hidden="true"
                                    ></i>
                                <?php endif; ?>
                            </div>
                            <div class="category-info">
                                <h3 class="category-title">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </h3>
                                <div class="category-count">
                                    <?php echo count($category['subcategories'] ?? []); ?> subcategories
                                </div>
                                <a 
                                    href="products.php?category=<?php echo $category['id']; ?>" 
                                    class="btn btn-outline"
                                    aria-label="Shop <?php echo htmlspecialchars($category['name']); ?>"
                                >
                                    Shop Now
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Newsletter Section -->
        <section class="newsletter" aria-labelledby="newsletter-heading">
            <div class="container">
                <div class="newsletter-content">
                    <div class="newsletter-text">
                        <h3 id="newsletter-heading">Stay Updated</h3>
                        <p>Subscribe to our newsletter for the latest products and exclusive offers</p>
                    </div>
                    <form class="newsletter-form" id="newsletterForm" aria-label="Newsletter subscription">
                        <input 
                            type="email" 
                            placeholder="Enter your email" 
                            class="newsletter-input" 
                            required
                            aria-label="Email address"
                            autocomplete="email"
                        >
                        <button type="submit" class="btn btn-primary" aria-label="Subscribe to newsletter">
                            Subscribe
                        </button>
                    </form>
                </div>
            </div>
        </section>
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
    <!-- MODALS -->
    <!-- ======================================================================== -->
    
    <!-- Login Modal -->
    <div class="modal" id="loginModal" role="dialog" aria-labelledby="login-title" aria-hidden="true">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="login-title">Login</h3>
                <button class="modal-close" aria-label="Close login modal">&times;</button>
            </div>
            <form id="loginForm" class="auth-form" aria-label="Login form">
                <div class="form-group">
                    <label for="loginEmail">Email</label>
                    <input 
                        type="email" 
                        id="loginEmail" 
                        name="email" 
                        required
                        autocomplete="email"
                        aria-describedby="login-email-error"
                    >
                </div>
                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <input 
                        type="password" 
                        id="loginPassword" 
                        name="password" 
                        required
                        autocomplete="current-password"
                        aria-describedby="login-password-error"
                    >
                </div>
                <button type="submit" class="btn btn-primary btn-block" aria-label="Login to account">
                    Login
                </button>
                <p class="auth-switch">
                    Don't have an account? 
                    <a href="#" id="switchToRegister" aria-label="Switch to registration form">
                        Register here
                    </a>
                </p>
            </form>
        </div>
    </div>

    <!-- Register Modal -->
    <div class="modal" id="registerModal" role="dialog" aria-labelledby="register-title" aria-hidden="true">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="register-title">Register</h3>
                <button class="modal-close" aria-label="Close registration modal">&times;</button>
            </div>
            <form id="registerForm" class="auth-form" aria-label="Registration form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="firstName">First Name</label>
                        <input 
                            type="text" 
                            id="firstName" 
                            name="first_name" 
                            required
                            autocomplete="given-name"
                            aria-describedby="first-name-error"
                        >
                    </div>
                    <div class="form-group">
                        <label for="lastName">Last Name</label>
                        <input 
                            type="text" 
                            id="lastName" 
                            name="last_name" 
                            required
                            autocomplete="family-name"
                            aria-describedby="last-name-error"
                        >
                    </div>
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        required
                        autocomplete="username"
                        aria-describedby="username-error"
                    >
                </div>
                <div class="form-group">
                    <label for="registerEmail">Email</label>
                    <input 
                        type="email" 
                        id="registerEmail" 
                        name="email" 
                        required
                        autocomplete="email"
                        aria-describedby="register-email-error"
                    >
                </div>
                <div class="form-group">
                    <label for="registerPassword">Password</label>
                    <input 
                        type="password" 
                        id="registerPassword" 
                        name="password" 
                        required
                        autocomplete="new-password"
                        aria-describedby="register-password-error"
                    >
                </div>
                <div class="form-group">
                    <label for="phone">Phone (Optional)</label>
                    <input 
                        type="tel" 
                        id="phone" 
                        name="phone"
                        autocomplete="tel"
                        aria-describedby="phone-error"
                    >
                </div>
                <button type="submit" class="btn btn-primary btn-block" aria-label="Create new account">
                    Register
                </button>
                <p class="auth-switch">
                    Already have an account? 
                    <a href="#" id="switchToLogin" aria-label="Switch to login form">
                        Login here
                    </a>
                </p>
            </form>
        </div>
    </div>

    <!-- ======================================================================== -->
    <!-- UI COMPONENTS -->
    <!-- ======================================================================== -->
    
    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner" aria-hidden="true">
        <div class="spinner" aria-label="Loading"></div>
    </div>

    <!-- Toast Notifications Container -->
    <div class="toast-container" id="toastContainer" aria-live="polite" aria-atomic="true"></div>

    <!-- ======================================================================== -->
    <!-- SCRIPTS -->
    <!-- ======================================================================== -->
    <script src="assets/js/main.js"></script>
</body>
</html>