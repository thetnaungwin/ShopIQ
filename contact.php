<?php
require_once 'config/database.php';

$message = '';
$messageType = '';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'contact_form') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $subject = sanitize($_POST['subject']);
    $message_text = sanitize($_POST['message']);
    
    // Basic validation
    if (empty($name) || empty($email) || empty($subject) || empty($message_text)) {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'error';
    } else {
        // In a real application, you would save this to a database or send an email
        $message = 'Thank you for your message! We will get back to you within 24 hours.';
        $messageType = 'success';
        
        // Clear form data
        $name = $email = $subject = $message_text = '';
    }
}

// Contact information
$contactInfo = [
    'phone' => '+1 (555) 123-4567',
    'email' => 'info@luxelane.com',
    'address' => '123 Commerce Street, City, State 12345',
    'hours' => 'Monday - Friday: 9:00 AM - 6:00 PM<br>Saturday: 10:00 AM - 4:00 PM<br>Sunday: Closed'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - LuxeLane</title>
    <meta name="description" content="Get in touch with LuxeLane. Contact us for support, inquiries, or feedback. We're here to help!">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="contact-page">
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
                    <li><a href="contact.php" class="nav-link active">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <div class="container">
            <div class="contact-page">
                <!-- Breadcrumb -->
                <nav class="breadcrumb">
                    <a href="index.php">Home</a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Contact</span>
                </nav>

                <!-- Page Header -->
                <div class="page-header">
                    <h1>Contact Us</h1>
                    <p>We'd love to hear from you. Send us a message and we'll respond as soon as possible.</p>
                </div>

                <div class="contact-content">
                    <!-- Contact Form -->
                    <div class="contact-form-section">
                        <h2>Send us a Message</h2>
                        
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $messageType; ?>">
                                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                                <?php echo htmlspecialchars($message); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" class="contact-form">
                            <input type="hidden" name="action" value="contact_form">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="name">Full Name *</label>
                                    <input 
                                        type="text" 
                                        id="name" 
                                        name="name" 
                                        value="<?php echo htmlspecialchars($name ?? ''); ?>"
                                        required
                                        autocomplete="name"
                                    >
                                </div>
                                <div class="form-group">
                                    <label for="email">Email Address *</label>
                                    <input 
                                        type="email" 
                                        id="email" 
                                        name="email" 
                                        value="<?php echo htmlspecialchars($email ?? ''); ?>"
                                        required
                                        autocomplete="email"
                                    >
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="subject">Subject *</label>
                                <input 
                                    type="text" 
                                    id="subject" 
                                    name="subject" 
                                    value="<?php echo htmlspecialchars($subject ?? ''); ?>"
                                    required
                                >
                            </div>
                            
                            <div class="form-group">
                                <label for="message">Message *</label>
                                <textarea 
                                    id="message" 
                                    name="message" 
                                    rows="6" 
                                    required
                                    placeholder="Tell us how we can help you..."
                                ><?php echo htmlspecialchars($message_text ?? ''); ?></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane"></i>
                                Send Message
                            </button>
                        </form>
                    </div>

                    <!-- Contact Information -->
                    <div class="contact-info-section">
                        <h2>Get in Touch</h2>
                        
                        <div class="contact-info-grid">
                            <div class="contact-info-item">
                                <div class="contact-icon">
                                    <i class="fas fa-phone"></i>
                                </div>
                                <div class="contact-details">
                                    <h3>Phone</h3>
                                    <p><a href="tel:<?php echo $contactInfo['phone']; ?>"><?php echo $contactInfo['phone']; ?></a></p>
                                </div>
                            </div>
                            
                            <div class="contact-info-item">
                                <div class="contact-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div class="contact-details">
                                    <h3>Email</h3>
                                    <p><a href="mailto:<?php echo $contactInfo['email']; ?>"><?php echo $contactInfo['email']; ?></a></p>
                                </div>
                            </div>
                            
                            <div class="contact-info-item">
                                <div class="contact-icon">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <div class="contact-details">
                                    <h3>Address</h3>
                                    <p><?php echo $contactInfo['address']; ?></p>
                                </div>
                            </div>
                            
                            <div class="contact-info-item">
                                <div class="contact-icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="contact-details">
                                    <h3>Business Hours</h3>
                                    <p><?php echo $contactInfo['hours']; ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Social Media -->
                        <div class="social-section">
                            <h3>Follow Us</h3>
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
                    </div>
                </div>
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
        .contact-page {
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
        
        .contact-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            margin-bottom: 3rem;
        }
        
        .contact-form-section,
        .contact-info-section {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            padding: 2rem;
        }
        
        .contact-form-section h2,
        .contact-info-section h2 {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--text-dark);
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
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border-light);
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-orange);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .btn-lg {
            padding: 16px 32px;
            font-size: 16px;
        }
        
        .contact-info-grid {
            display: grid;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .contact-info-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .contact-icon {
            width: 50px;
            height: 50px;
            background: var(--primary-orange-light);
            color: var(--primary-orange);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        
        .contact-details h3 {
            font-size: 1.125rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }
        
        .contact-details p {
            color: var(--text-medium);
            margin: 0;
        }
        
        .contact-details a {
            color: var(--primary-orange);
            text-decoration: none;
        }
        
        .contact-details a:hover {
            text-decoration: underline;
        }
        
        .social-section {
            border-top: 1px solid var(--border-light);
            padding-top: 1.5rem;
        }
        
        .social-section h3 {
            font-size: 1.125rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }
        
        .social-links {
            display: flex;
            gap: 1rem;
        }
        
        .social-links a {
            width: 40px;
            height: 40px;
            background: var(--primary-orange);
            color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .social-links a:hover {
            background: var(--primary-orange-hover);
            transform: translateY(-2px);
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
            
            .contact-content {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .contact-form-section,
            .contact-info-section {
                padding: 1.5rem;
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
