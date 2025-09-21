<?php
require_once 'config/database.php';

// Sample blog posts data (in a real application, this would come from a database)
$blogPosts = [
    [
        'id' => 1,
        'title' => 'The Latest Trends in Modern Furniture Design',
        'excerpt' => 'Discover the newest trends in modern furniture design that are shaping homes in 2024.',
        'content' => 'Modern furniture design continues to evolve with innovative materials, sustainable practices, and minimalist aesthetics...',
        'author' => 'Sarah Johnson',
        'date' => '2024-01-15',
        'image' => 'https://www.marthastewart.com/thmb/LaYmyiA1c-J0kvd0ERCL5-30ch4=/1500x0/filters:no_upscale():max_bytes(150000):strip_icc()/spanish-art-deco-home-tour-living-room-0120-2000-e206e51ef737424aaa6eab5f500f5b84.jpg',
        'category' => 'Furniture',
        'url' => 'https://metercube.com/blog/home-furniture-design-trends/'
    ],
    [
        'id' => 2,
        'title' => 'Sustainable Fashion: A Guide to Eco-Friendly Clothing',
        'excerpt' => 'Learn how to build a sustainable wardrobe with eco-friendly clothing choices.',
        'content' => 'Sustainable fashion is more than just a trend - it\'s a movement towards a better future...',
        'author' => 'Michael Chen',
        'date' => '2024-01-12',
        'image' => 'https://www.fabricakraft.com/cdn/shop/articles/empowering-women-with-sustainable-fashion-a-guide-to-ethical-and-eco-friendly-choices.jpg?v=1702682846',
        'category' => 'Fashion',
        'url' => 'https://ecentric.in/blogs/blog/how-to-build-a-sustainable-wardrobe-with-eco-friendly-clothes'
    ],
    [
        'id' => 3,
        'title' => 'Choosing the Perfect Shoes for Every Occasion',
        'excerpt' => 'From casual to formal, find the right shoes for every event in your life.',
        'content' => 'Shoes are more than just footwear - they\'re an expression of your style and personality...',
        'author' => 'Emma Davis',
        'date' => '2024-01-10',
        'image' => 'https://www.styledbysally.com.au/wp-content/uploads/2023/09/blog-man-shoes@2x.jpg',
        'category' => 'Shoes',
        'url' => 'https://www.staedterstyle.com/choose-the-right-shoes-for-every-outfit/'
    ],
    [
        'id' => 4,
        'title' => 'Accessorizing Like a Pro: Tips from Fashion Experts',
        'excerpt' => 'Master the art of accessorizing with these expert tips and tricks.',
        'content' => 'Accessories can make or break an outfit. Learn how to choose and style accessories...',
        'author' => 'Alex Rodriguez',
        'date' => '2024-01-08',
        'image' => 'https://www.lovehappensmag.com/blog/wp-content/uploads/2023/07/jess-harper-sunday-uRuF9ABj0NY-unsplash.jpg',
        'category' => 'Accessories',
        'url' => 'https://www.pavilionsshopping.com/beauty/accessorize-like-a-pro-secrets-from-fashion-experts-on-perfecting-your-look/'
    ],
    [
        'id' => 5,
        'title' => 'Home Decorating Ideas for Small Spaces',
        'excerpt' => 'Transform your small space into a stylish and functional home.',
        'content' => 'Small spaces don\'t have to feel cramped. With the right design choices...',
        'author' => 'Lisa Wang',
        'date' => '2024-01-05',
        'image' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS9JQvo0sIMS8xfG5JtvABagyBv69lK5lbSKg&s',
        'category' => 'Home Decor',
        'url' => 'https://www.housebeautiful.com/home-remodeling/interior-designers/tips/g1454/small-space-design-ideas/'
    ],
    [
        'id' => 6,
        'title' => 'The Psychology of Color in Interior Design',
        'excerpt' => 'Understand how colors affect mood and create the perfect atmosphere.',
        'content' => 'Colors have a profound impact on our emotions and well-being...',
        'author' => 'David Kim',
        'date' => '2024-01-03',
        'image' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRiYdurFMrFj8NCjTjt9nE1phh8GfL5HaAKTQ&s',
        'category' => 'Design',
        'url' => 'https://www.spoken.io/blog/the-psychology-of-color-in-interior-design'
    ]
];

// Get current page for pagination
$page = $_GET['page'] ?? 1;
$postsPerPage = 6;
$totalPosts = count($blogPosts);
$totalPages = ceil($totalPosts / $postsPerPage);
$offset = ($page - 1) * $postsPerPage;
$currentPosts = array_slice($blogPosts, $offset, $postsPerPage);

// Function to format date
function formatDate($date) {
    return date('F j, Y', strtotime($date));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog - LuxeLane</title>
    <meta name="description" content="Stay updated with the latest trends in furniture, fashion, shoes, and accessories on LuxeLane's blog.">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="blog-page">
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
                    <li><a href="blog.php" class="nav-link active">Blog</a></li>
                    <li><a href="about.php" class="nav-link">About Us</a></li>
                    <li><a href="contact.php" class="nav-link">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <div class="container">
            <div class="blog-page">
                <!-- Breadcrumb -->
                <nav class="breadcrumb">
                    <a href="index.php">Home</a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Blog</span>
                </nav>

                <!-- Page Header -->
                <div class="page-header">
                    <h1>Our Blog</h1>
                    <p>Stay updated with the latest trends, tips, and insights in furniture, fashion, and lifestyle</p>
                </div>

                <!-- Blog Posts Grid -->
                <div class="blog-grid">
                    <?php foreach ($currentPosts as $post): ?>
                        <article class="blog-card">
                            <div class="blog-image">
                                <img src="<?php echo $post['image']; ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" loading="lazy">
                                <div class="blog-category">
                                    <?php echo $post['category']; ?>
                                </div>
                            </div>
                            <div class="blog-content">
                                <div class="blog-meta">
                                    <span class="blog-date">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo formatDate($post['date']); ?>
                                    </span>
                                    <span class="blog-author">
                                        <i class="fas fa-user"></i>
                                        <?php echo $post['author']; ?>
                                    </span>
                                </div>
                                <h2 class="blog-title">
                                    <a href="<?php echo isset($post['url']) ? $post['url'] : 'blog-post.php?id=' . $post['id']; ?>" 
                                       <?php echo isset($post['url']) ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>>
                                        <?php echo htmlspecialchars($post['title']); ?>
                                    </a>
                                </h2>
                                <p class="blog-excerpt">
                                    <?php echo htmlspecialchars($post['excerpt']); ?>
                                </p>
                                <a href="<?php echo isset($post['url']) ? $post['url'] : 'blog-post.php?id=' . $post['id']; ?>" 
                                   class="read-more"
                                   <?php echo isset($post['url']) ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>>
                                    Read More <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </article>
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
            </div>
        </div>
    </main>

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

    <style>
        .blog-page {
            padding: 0;
            margin: 0;
        }
        
        .main-content {
            padding: 2rem 0;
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
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }
        
        .page-header p {
            font-size: 1.125rem;
            color: var(--text-medium);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .blog-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .blog-card {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px var(--shadow-light);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .blog-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px var(--shadow-medium);
        }
        
        .blog-image {
            position: relative;
            height: 250px;
            overflow: hidden;
        }
        
        .blog-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .blog-card:hover .blog-image img {
            transform: scale(1.05);
        }
        
        .blog-category {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: var(--primary-orange);
            color: var(--white);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .blog-content {
            padding: 1.5rem;
        }
        
        .blog-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.875rem;
            color: var(--text-medium);
        }
        
        .blog-meta span {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .blog-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
            line-height: 1.3;
        }
        
        .blog-title a {
            color: var(--text-dark);
            transition: color 0.3s ease;
        }
        
        .blog-title a:hover {
            color: var(--primary-orange);
        }
        
        .blog-excerpt {
            color: var(--text-medium);
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }
        
        .read-more {
            color: var(--primary-orange);
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .read-more:hover {
            color: var(--primary-orange-hover);
            transform: translateX(4px);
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
        
        /* Modal Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 3000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .modal.active {
            opacity: 1;
            visibility: visible;
        }
        
        .modal-content {
            background: var(--white);
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }
        
        .modal.active .modal-content {
            transform: scale(1);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 2rem 2rem 1rem;
            border-bottom: 1px solid var(--border-light);
        }
        
        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
            color: var(--text-dark);
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-medium);
            transition: color 0.3s ease;
        }
        
        .modal-close:hover {
            color: var(--text-dark);
        }
        
        /* Auth Form Styles */
        .auth-form {
            padding: 2rem;
        }
        
        .auth-form .form-group {
            margin-bottom: 1.5rem;
        }
        
        .auth-form .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .auth-form label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-dark);
        }
        
        .auth-form input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border-light);
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
            font-family: inherit;
        }
        
        .auth-form input:focus {
            outline: none;
            border-color: var(--primary-orange);
        }
        
        .btn-full {
            width: 100%;
            padding: 12px;
            font-size: 16px;
        }
        
        .auth-switch {
            text-align: center;
            margin-top: 1rem;
            color: var(--text-medium);
        }
        
        .auth-switch a {
            color: var(--primary-orange);
            text-decoration: none;
        }
        
        .auth-switch a:hover {
            text-decoration: underline;
        }
        
        /* Toast Styles */
        .toast-container {
            position: fixed;
            top: 2rem;
            right: 2rem;
            z-index: 4000;
        }
        
        .toast {
            background: var(--white);
            border-radius: 8px;
            box-shadow: 0 4px 20px var(--shadow-light);
            padding: 1rem 1.5rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            min-width: 300px;
            transform: translateX(100%);
            transition: transform 0.3s ease;
        }
        
        .toast.show {
            transform: translateX(0);
        }
        
        .toast.success {
            border-left: 4px solid var(--accent-green);
        }
        
        .toast.error {
            border-left: 4px solid var(--primary-orange);
        }
        
        .toast.warning {
            border-left: 4px solid var(--accent-blue);
        }
        
        .toast-icon {
            font-size: 1.25rem;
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
            margin-bottom: 0.25rem;
        }
        
        .toast-message {
            font-size: 14px;
            color: var(--text-medium);
        }
        
        .toast-close {
            background: none;
            border: none;
            font-size: 1.25rem;
            cursor: pointer;
            color: var(--text-medium);
        }
        
        /* Loading Spinner */
        .loading-spinner {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 5000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .loading-spinner.active {
            opacity: 1;
            visibility: visible;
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
            
            .blog-grid {
                grid-template-columns: 1fr;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .blog-meta {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .modal-content {
                width: 95%;
                margin: 1rem;
            }
            
            .auth-form .form-row {
                grid-template-columns: 1fr;
            }
            
            .toast {
                min-width: auto;
                width: calc(100vw - 4rem);
            }
        }
    </style>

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
                        <label for="firstName">First Name</label>
                        <input type="text" id="firstName" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="lastName">Last Name</label>
                        <input type="text" id="lastName" name="last_name" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="registerEmail">Email</label>
                    <input type="email" id="registerEmail" name="email" required>
                </div>
                <div class="form-group">
                    <label for="registerPassword">Password</label>
                    <input type="password" id="registerPassword" name="password" required>
                </div>
                <div class="form-group">
                    <label for="confirmPassword">Confirm Password</label>
                    <input type="password" id="confirmPassword" name="confirm_password" required>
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
    </script>
</body>
</html>
