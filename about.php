<?php
require_once 'config/database.php';

// Company information
$companyInfo = [
    'founded' => '2020',
    'employees' => '50+',
    'customers' => '10,000+',
    'products' => '5,000+',
    'mission' => 'To provide high-quality, stylish products that enhance our customers\' lifestyles while maintaining sustainable and ethical business practices.',
    'vision' => 'To become the leading destination for modern furniture, fashion, and lifestyle products, known for our exceptional quality, customer service, and commitment to sustainability.'
];

// Team members
$teamMembers = [
    [
        'name' => 'Sarah Johnson',
        'position' => 'CEO & Founder',
        'image' => 'https://m.media-amazon.com/images/M/MV5BNDkzN2Y3NzAtYTIzNS00OTg5LWEwN2MtZjVlNmQ3NWRkOGU4XkEyXkFqcGc@._V1_.jpg',
        'bio' => 'With over 15 years of experience in retail and e-commerce, Sarah founded LuxeLane with a vision to create a curated shopping experience.',
        'linkedin' => '#'
    ],
    [
        'name' => 'Michael Chen',
        'position' => 'CTO',
        'image' => 'https://harvardtechnologyreview.com/wp-content/uploads/2023/10/image.jpeg',
        'bio' => 'Michael leads our technology initiatives, ensuring a seamless and innovative shopping experience for our customers.',
        'linkedin' => '#'
    ],
    [
        'name' => 'Emma Davis',
        'position' => 'Head of Design',
        'image' => 'https://pulitzercenter.org/sites/default/files/2021-05/Davis%20Headshot.jpg',
        'bio' => 'Emma curates our product selection, ensuring every item meets our high standards for quality and style.',
        'linkedin' => '#'
    ],
    [
        'name' => 'David Rodriguez',
        'position' => 'Head of Operations',
        'image' => 'https://variety.com/wp-content/uploads/2020/11/david-rodriguez.jpg',
        'bio' => 'David oversees our supply chain and logistics, ensuring timely delivery and excellent customer service.',
        'linkedin' => '#'
    ]
];

// Company values
$values = [
    [
        'icon' => 'fas fa-heart',
        'title' => 'Quality First',
        'description' => 'We carefully curate every product to ensure it meets our high standards for quality, durability, and style.'
    ],
    [
        'icon' => 'fas fa-leaf',
        'title' => 'Sustainability',
        'description' => 'We are committed to sustainable practices, from sourcing eco-friendly materials to reducing our carbon footprint.'
    ],
    [
        'icon' => 'fas fa-users',
        'title' => 'Customer Focus',
        'description' => 'Our customers are at the heart of everything we do. We strive to provide exceptional service and support.'
    ],
    [
        'icon' => 'fas fa-lightbulb',
        'title' => 'Innovation',
        'description' => 'We continuously innovate to bring you the latest trends and cutting-edge products.'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - LuxeLane</title>
    <meta name="description" content="Learn about LuxeLane's mission, values, and team. Discover our commitment to quality, sustainability, and exceptional customer service.">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="about-page">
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
                    <li><a href="about.php" class="nav-link active">About Us</a></li>
                    <li><a href="contact.php" class="nav-link">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <div class="container">
            <div class="about-page">
                <!-- Breadcrumb -->
                <nav class="breadcrumb">
                    <a href="index.php">Home</a>
                    <i class="fas fa-chevron-right"></i>
                    <span>About Us</span>
                </nav>

                <!-- Hero Section -->
                <section class="about-hero">
                    <div class="hero-content">
                        <h1>About LuxeLane</h1>
                        <p class="hero-subtitle">Your trusted partner in modern lifestyle and home design</p>
                        <p class="hero-description">
                            Founded in <?php echo $companyInfo['founded']; ?>, LuxeLane has grown from a small startup to a leading online destination for modern furniture, fashion, and lifestyle products. We serve over <?php echo $companyInfo['customers']; ?> customers worldwide with our curated selection of <?php echo $companyInfo['products']; ?>+ products.
                        </p>
                    </div>
                </section>

                <!-- Stats Section -->
                <section class="stats-section">
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $companyInfo['founded']; ?></div>
                            <div class="stat-label">Founded</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $companyInfo['employees']; ?></div>
                            <div class="stat-label">Team Members</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $companyInfo['customers']; ?></div>
                            <div class="stat-label">Happy Customers</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $companyInfo['products']; ?>+</div>
                            <div class="stat-label">Products</div>
                        </div>
                    </div>
                </section>

                <!-- Mission & Vision -->
                <section class="mission-vision">
                    <div class="mission-vision-grid">
                        <div class="mission-card">
                            <div class="card-icon">
                                <i class="fas fa-bullseye"></i>
                            </div>
                            <h2>Our Mission</h2>
                            <p><?php echo $companyInfo['mission']; ?></p>
                        </div>
                        <div class="vision-card">
                            <div class="card-icon">
                                <i class="fas fa-eye"></i>
                            </div>
                            <h2>Our Vision</h2>
                            <p><?php echo $companyInfo['vision']; ?></p>
                        </div>
                    </div>
                </section>

                <!-- Values Section -->
                <section class="values-section">
                    <div class="section-header">
                        <h2>Our Values</h2>
                        <p>The principles that guide everything we do</p>
                    </div>
                    <div class="values-grid">
                        <?php foreach ($values as $value): ?>
                            <div class="value-card">
                                <div class="value-icon">
                                    <i class="<?php echo $value['icon']; ?>"></i>
                                </div>
                                <h3><?php echo $value['title']; ?></h3>
                                <p><?php echo $value['description']; ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Team Section -->
                <section class="team-section">
                    <div class="section-header">
                        <h2>Meet Our Team</h2>
                        <p>The passionate people behind LuxeLane</p>
                    </div>
                    <div class="team-grid">
                        <?php foreach ($teamMembers as $member): ?>
                            <div class="team-card">
                                <div class="team-image">
                                    <img src="<?php echo $member['image']; ?>" alt="<?php echo $member['name']; ?>" loading="lazy">
                                </div>
                                <div class="team-info">
                                    <h3><?php echo $member['name']; ?></h3>
                                    <p class="team-position"><?php echo $member['position']; ?></p>
                                    <p class="team-bio"><?php echo $member['bio']; ?></p>
                                    <a href="<?php echo $member['linkedin']; ?>" class="team-linkedin" target="_blank">
                                        <i class="fab fa-linkedin"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- CTA Section -->
                <section class="cta-section">
                    <div class="cta-content">
                        <h2>Ready to Transform Your Space?</h2>
                        <p>Discover our curated collection of modern furniture, fashion, and lifestyle products.</p>
                        <a href="products.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-shopping-bag"></i>
                            Shop Now
                        </a>
                    </div>
                </section>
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
        .about-page {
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
        
        .about-hero {
            text-align: center;
            margin-bottom: 4rem;
            padding: 3rem 0;
            background: var(--white);
            border-radius: 16px;
            box-shadow: 0 4px 20px var(--shadow-light);
        }
        
        .about-hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }
        
        .hero-subtitle {
            font-size: 1.25rem;
            color: var(--primary-orange);
            font-weight: 500;
            margin-bottom: 1.5rem;
        }
        
        .hero-description {
            font-size: 1.125rem;
            color: var(--text-medium);
            max-width: 800px;
            margin: 0 auto;
            line-height: 1.6;
        }
        
        .stats-section {
            margin-bottom: 4rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }
        
        .stat-item {
            text-align: center;
            background: var(--white);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-orange);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-medium);
            font-weight: 500;
        }
        
        .mission-vision {
            margin-bottom: 4rem;
        }
        
        .mission-vision-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        .mission-card,
        .vision-card {
            background: var(--white);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            text-align: center;
        }
        
        .card-icon {
            width: 80px;
            height: 80px;
            background: var(--primary-orange-light);
            color: var(--primary-orange);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1.5rem;
        }
        
        .mission-card h2,
        .vision-card h2 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }
        
        .mission-card p,
        .vision-card p {
            color: var(--text-medium);
            line-height: 1.6;
        }
        
        .values-section {
            margin-bottom: 4rem;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .section-header h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }
        
        .section-header p {
            color: var(--text-medium);
            font-size: 1.125rem;
        }
        
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }
        
        .value-card {
            background: var(--white);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .value-card:hover {
            transform: translateY(-5px);
        }
        
        .value-icon {
            width: 60px;
            height: 60px;
            background: var(--primary-orange-light);
            color: var(--primary-orange);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 1rem;
        }
        
        .value-card h3 {
            font-size: 1.25rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }
        
        .value-card p {
            color: var(--text-medium);
            line-height: 1.6;
        }
        
        .team-section {
            margin-bottom: 4rem;
        }
        
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }
        
        .team-card {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px var(--shadow-light);
            transition: transform 0.3s ease;
        }
        
        .team-card:hover {
            transform: translateY(-5px);
        }
        
        .team-image {
            height: 250px;
            overflow: hidden;
        }
        
        .team-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .team-info {
            padding: 1.5rem;
            text-align: center;
        }
        
        .team-info h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }
        
        .team-position {
            color: var(--primary-orange);
            font-weight: 500;
            margin-bottom: 1rem;
        }
        
        .team-bio {
            color: var(--text-medium);
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .team-linkedin {
            color: var(--primary-orange);
            font-size: 1.25rem;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .team-linkedin:hover {
            color: var(--primary-orange-hover);
        }
        
        .cta-section {
            background: lightgray;
            color: var(--text-dark);
            padding: 3rem 2rem;
            border-radius: 16px;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .cta-content h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        
        .cta-content p {
            font-size: 1.125rem;
            margin-bottom: 2rem;
            opacity: 0.9;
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
            
            .about-hero h1 {
                font-size: 2rem;
            }
            
            .mission-vision-grid {
                grid-template-columns: 1fr;
            }
            
            .values-grid,
            .team-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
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
