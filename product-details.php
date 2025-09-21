<?php
require_once 'config/database.php';
require_once 'classes/Product.php';
require_once 'classes/Category.php';
require_once 'auth.php';

// Helper functions are available from config/database.php

// Get product ID from URL
$productId = $_GET['id'] ?? null;

if (!$productId) {
    header('Location: products.php');
    exit;
}

$product = new Product();
$category = new Category();

// Get product details
$productData = $product->getProductById($productId);

if (!$productData) {
    header('Location: products.php');
    exit;
}

// Get categories for navigation
$categories = $category->getAllCategories();

$pageTitle = $productData['name'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - LuxeLane</title>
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
            <!-- Breadcrumb -->
            <nav class="breadcrumb">
                <a href="index.php">Home</a>
                <i class="fas fa-chevron-right"></i>
                <a href="products.php">Products</a>
                <i class="fas fa-chevron-right"></i>
                <a href="products.php?category=<?php echo $productData['category_id']; ?>"><?php echo $productData['category_name']; ?></a>
                <i class="fas fa-chevron-right"></i>
                <span><?php echo $productData['name']; ?></span>
            </nav>

            <!-- Product Details -->
            <div class="product-details">
                <div class="product-gallery">
                    <div class="main-image">
                        <img id="mainProductImage" src="<?php echo !empty($productData['images']) ? $productData['images'][0]['image_url'] : 'assets/images/placeholder.jpg'; ?>" 
                             alt="<?php echo $productData['name']; ?>">
                        <?php if ($productData['discount_price']): ?>
                            <div class="product-badge">
                                -<?php echo calculateDiscount($productData['price'], $productData['discount_price']); ?>%
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($productData['images']) && count($productData['images']) > 1): ?>
                        <div class="thumbnail-images">
                            <?php foreach ($productData['images'] as $index => $image): ?>
                                <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" 
                                     data-image="<?php echo $image['image_url']; ?>">
                                    <img src="<?php echo $image['image_url']; ?>" alt="<?php echo $productData['name']; ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="product-info">
                    <div class="product-category"><?php echo $productData['category_name']; ?></div>
                    <h1 class="product-title"><?php echo $productData['name']; ?></h1>
                    
                    <div class="product-rating">
                        <div class="stars">★★★★★</div>
                        <span class="rating-text">(4.5) • 128 reviews</span>
                    </div>

                    <div class="product-price">
                        <span class="price-current"><?php echo formatPrice($productData['discount_price'] ?: $productData['price']); ?></span>
                        <?php if ($productData['discount_price']): ?>
                            <span class="price-original"><?php echo formatPrice($productData['price']); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="product-description">
                        <h3>Description</h3>
                        <p><?php echo nl2br(htmlspecialchars($productData['description'])); ?></p>
                    </div>

                    <div class="product-specs">
                        <h3>Product Details</h3>
                        <div class="specs-grid">
                            <div class="spec-item">
                                <span class="spec-label">Brand:</span>
                                <span class="spec-value"><?php echo $productData['brand'] ?: 'N/A'; ?></span>
                            </div>
                            <div class="spec-item">
                                <span class="spec-label">SKU:</span>
                                <span class="spec-value"><?php echo $productData['sku'] ?: 'N/A'; ?></span>
                            </div>
                            <div class="spec-item">
                                <span class="spec-label">Stock:</span>
                                <span class="spec-value <?php echo $productData['stock_quantity'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                                    <?php echo $productData['stock_quantity'] > 0 ? $productData['stock_quantity'] . ' available' : 'Out of stock'; ?>
                                </span>
                            </div>
                            <div class="spec-item">
                                <span class="spec-label">Category:</span>
                                <span class="spec-value"><?php echo $productData['category_name']; ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="product-actions">
                        <div class="quantity-selector">
                            <label for="quantity">Quantity:</label>
                            <div class="quantity-controls">
                                <button type="button" class="quantity-btn" id="decreaseQty">-</button>
                                <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo $productData['stock_quantity']; ?>">
                                <button type="button" class="quantity-btn" id="increaseQty">+</button>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button class="btn btn-primary btn-large add-to-cart" 
                                    data-product-id="<?php echo $productData['id']; ?>"
                                    <?php echo $productData['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                                <i class="fas fa-shopping-cart"></i>
                                <?php echo $productData['stock_quantity'] > 0 ? 'Add to Cart' : 'Out of Stock'; ?>
                            </button>
                            
                            <button class="btn btn-outline wishlist-btn" 
                                    data-product-id="<?php echo $productData['id']; ?>"
                                    title="Add to Wishlist">
                                <i class="far fa-heart"></i>
                            </button>
                        </div>
                    </div>

                    <div class="product-features">
                        <div class="feature">
                            <i class="fas fa-shipping-fast"></i>
                            <div>
                                <h4>Free Shipping</h4>
                                <p>On orders over $50</p>
                            </div>
                        </div>
                        <div class="feature">
                            <i class="fas fa-undo"></i>
                            <div>
                                <h4>Easy Returns</h4>
                                <p>30-day return policy</p>
                            </div>
                        </div>
                        <div class="feature">
                            <i class="fas fa-shield-alt"></i>
                            <div>
                                <h4>Secure Payment</h4>
                                <p>100% secure checkout</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Related Products -->
            <?php if (!empty($productData['related_products'])): ?>
                <section class="related-products">
                    <h2>Related Products</h2>
                    <div class="products-grid">
                        <?php foreach ($productData['related_products'] as $relatedProduct): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <img src="<?php echo $relatedProduct['primary_image'] ?: 'assets/images/placeholder.jpg'; ?>" 
                                         alt="<?php echo $relatedProduct['name']; ?>">
                                    <?php if ($relatedProduct['discount_price']): ?>
                                        <div class="product-badge">
                                            -<?php echo calculateDiscount($relatedProduct['price'], $relatedProduct['discount_price']); ?>%
                                        </div>
                                    <?php endif; ?>
                                    <div class="product-actions">
                                        <button class="action-btn wishlist-btn" data-product-id="<?php echo $relatedProduct['id']; ?>" title="Add to Wishlist">
                                            <i class="far fa-heart"></i>
                                        </button>
                                        <a href="product-details.php?id=<?php echo $relatedProduct['id']; ?>" class="action-btn" title="Quick View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </div>
                                <div class="product-info">
                                    <div class="product-category"><?php echo $relatedProduct['category_name'] ?: 'Uncategorized'; ?></div>
                                    <h3 class="product-title">
                                        <a href="product-details.php?id=<?php echo $relatedProduct['id']; ?>">
                                            <?php echo $relatedProduct['name']; ?>
                                        </a>
                                    </h3>
                                    <div class="product-price">
                                        <span class="price-current"><?php echo formatPrice($relatedProduct['discount_price'] ?: $relatedProduct['price']); ?></span>
                                        <?php if ($relatedProduct['discount_price']): ?>
                                            <span class="price-original"><?php echo formatPrice($relatedProduct['price']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="product-rating">
                                        <div class="stars">★★★★★</div>
                                        <span class="rating-text">(4.5)</span>
                                    </div>
                                    <button class="add-to-cart" data-product-id="<?php echo $relatedProduct['id']; ?>">
                                        Add to Cart
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <style>
        .product-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            margin: 2rem 0;
            padding: 2rem 0;
        }

        .product-gallery {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .main-image {
            position: relative;
            width: 100%;
            height: 500px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .main-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .main-image:hover img {
            transform: scale(1.05);
        }

        .thumbnail-images {
            display: flex;
            gap: 0.5rem;
            overflow-x: auto;
            padding: 0.5rem 0;
        }

        .thumbnail {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }

        .thumbnail.active {
            border-color: var(--primary-orange);
        }

        .thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-info {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .product-category {
            color: var(--primary-orange);
            font-weight: 500;
            text-transform: uppercase;
            font-size: 0.875rem;
            letter-spacing: 0.5px;
        }

        .product-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin: 0;
            line-height: 1.2;
        }

        .product-rating {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .stars {
            color: #ffc107;
            font-size: 1.125rem;
        }

        .rating-text {
            color: var(--text-light);
            font-size: 0.875rem;
        }

        .product-price {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .price-current {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-orange);
        }

        .price-original {
            font-size: 1.25rem;
            color: var(--text-light);
            text-decoration: line-through;
        }

        .product-description h3,
        .product-specs h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }

        .product-description p {
            color: var(--text-medium);
            line-height: 1.6;
        }

        .specs-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .spec-item {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem;
            background: var(--neutral-light);
            border-radius: 8px;
        }

        .spec-label {
            font-weight: 500;
            color: var(--text-dark);
        }

        .spec-value {
            color: var(--text-medium);
        }

        .spec-value.in-stock {
            color: var(--accent-green);
            font-weight: 500;
        }

        .spec-value.out-of-stock {
            color: var(--primary-orange);
            font-weight: 500;
        }

        .product-actions {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .quantity-selector label {
            font-weight: 500;
            color: var(--text-dark);
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            border: 2px solid var(--border-light);
            border-radius: 8px;
            overflow: hidden;
        }

        .quantity-btn {
            width: 40px;
            height: 40px;
            border: none;
            background: var(--white);
            color: var(--text-dark);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.125rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .quantity-btn:hover {
            background: var(--neutral-light);
        }

        .quantity-controls input {
            width: 60px;
            height: 40px;
            border: none;
            text-align: center;
            font-size: 1rem;
            font-weight: 500;
            color: var(--text-dark);
        }

        .quantity-controls input:focus {
            outline: none;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn-large {
            flex: 1;
            height: 50px;
            font-size: 1.125rem;
            font-weight: 600;
        }

        .btn-outline {
            width: 50px;
            height: 50px;
            border: 2px solid var(--border-light);
            background: var(--white);
            color: var(--text-dark);
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .btn-outline:hover {
            border-color: var(--primary-orange);
            color: var(--primary-orange);
        }

        .wishlist-btn.active {
            background: var(--primary-orange);
            border-color: var(--primary-orange);
            color: white;
        }

        .product-features {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            padding: 1.5rem;
            background: var(--neutral-light);
            border-radius: 12px;
        }

        .feature {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .feature i {
            width: 40px;
            height: 40px;
            background: var(--primary-orange);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.125rem;
        }

        .feature h4 {
            margin: 0 0 0.25rem 0;
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        .feature p {
            margin: 0;
            font-size: 0.875rem;
            color: var(--text-light);
        }

        .related-products {
            margin-top: 4rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border-light);
        }

        .related-products h2 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 2rem;
            text-align: center;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            color: var(--text-light);
        }

        .breadcrumb a {
            color: var(--primary-orange);
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .product-details {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .product-title {
                font-size: 2rem;
            }

            .specs-grid {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-outline {
                width: 100%;
            }

            .product-features {
                flex-direction: column;
            }

            .feature {
                flex-direction: column;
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

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize image gallery
            initImageGallery();
            
            // Initialize quantity controls
            initQuantityControls();
            
            // Initialize wishlist functionality
            <?php if (isLoggedIn()): ?>
                initWishlist();
            <?php endif; ?>
            
            // Update cart count
            updateCartCount();
        });

        function initImageGallery() {
            const thumbnails = document.querySelectorAll('.thumbnail');
            const mainImage = document.getElementById('mainProductImage');

            thumbnails.forEach(thumbnail => {
                thumbnail.addEventListener('click', function() {
                    // Remove active class from all thumbnails
                    thumbnails.forEach(t => t.classList.remove('active'));
                    
                    // Add active class to clicked thumbnail
                    this.classList.add('active');
                    
                    // Update main image
                    const imageUrl = this.dataset.image;
                    mainImage.src = imageUrl;
                });
            });
        }

        function initQuantityControls() {
            const decreaseBtn = document.getElementById('decreaseQty');
            const increaseBtn = document.getElementById('increaseQty');
            const quantityInput = document.getElementById('quantity');

            decreaseBtn.addEventListener('click', function() {
                const currentValue = parseInt(quantityInput.value);
                if (currentValue > 1) {
                    quantityInput.value = currentValue - 1;
                }
            });

            increaseBtn.addEventListener('click', function() {
                const currentValue = parseInt(quantityInput.value);
                const maxValue = parseInt(quantityInput.max);
                if (currentValue < maxValue) {
                    quantityInput.value = currentValue + 1;
                }
            });
        }

        function initWishlist() {
            const wishlistButtons = document.querySelectorAll('.wishlist-btn');
            
            // Check initial wishlist status
            wishlistButtons.forEach(async (button) => {
                const productId = button.dataset.productId;
                try {
                    const response = await fetch(`wishlist.php?action=check_wishlist&product_id=${productId}`);
                    const result = await response.json();
                    if (result.in_wishlist) {
                        button.classList.add('active');
                        button.querySelector('i').className = 'fas fa-heart';
                    }
                } catch (error) {
                    console.error('Error checking wishlist status:', error);
                }
            });

            // Add click handlers
            wishlistButtons.forEach(button => {
                button.addEventListener('click', async function() {
                    const productId = this.dataset.productId;
                    const isActive = this.classList.contains('active');
                    
                    try {
                        const response = await fetch('wishlist.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                action: isActive ? 'remove' : 'add',
                                product_id: productId
                            })
                        });
                        
                        const result = await response.json();
                        
                        if (result.success) {
                            if (isActive) {
                                this.classList.remove('active');
                                this.querySelector('i').className = 'far fa-heart';
                                showToast('Removed from wishlist', 'success');
                            } else {
                                this.classList.add('active');
                                this.querySelector('i').className = 'fas fa-heart';
                                showToast('Added to wishlist', 'success');
                            }
                            updateWishlistCount();
                        } else {
                            showToast(result.message || 'Something went wrong', 'error');
                        }
                    } catch (error) {
                        console.error('Error updating wishlist:', error);
                        showToast('Something went wrong', 'error');
                    }
                });
            });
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
