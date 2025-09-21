<?php
require_once 'config/database.php';
require_once 'classes/Order.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('products.php');
}

$orderId = $_GET['order_id'] ?? null;
if (!$orderId) {
    redirect('orders.php');
}

$order = new Order();
$orderData = $order->getOrderById($orderId, $_SESSION['user_id']);

if (!$orderData) {
    redirect('orders.php');
}

// Parse addresses
$shippingAddress = json_decode($orderData['shipping_address'], true);
$billingAddress = json_decode($orderData['billing_address'], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - LuxeLane</title>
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
                <div class="checkout-progress">
                    <div class="progress-step completed">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Cart</span>
                    </div>
                    <div class="progress-step completed">
                        <i class="fas fa-credit-card"></i>
                        <span>Checkout</span>
                    </div>
                    <div class="progress-step active">
                        <i class="fas fa-check"></i>
                        <span>Complete</span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="order-confirmation">
                <div class="confirmation-header">
                    <div class="success-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h1>Order Confirmed!</h1>
                    <p>Thank you for your order. We've received your order and will process it shortly.</p>
                </div>
                
                <div class="order-details">
                    <div class="order-info">
                        <h2>Order Information</h2>
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Order Number:</label>
                                <span class="order-number"><?php echo $orderData['order_number']; ?></span>
                            </div>
                            <div class="info-item">
                                <label>Order Date:</label>
                                <span><?php echo date('F j, Y', strtotime($orderData['created_at'])); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Order Status:</label>
                                <span class="status status-<?php echo $orderData['order_status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $orderData['order_status'])); ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <label>Payment Status:</label>
                                <span class="status status-<?php echo $orderData['payment_status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $orderData['payment_status'])); ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <label>Total Amount:</label>
                                <span class="total-amount"><?php echo formatPrice($orderData['total_amount']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Payment Method:</label>
                                <span><?php echo ucfirst(str_replace('_', ' ', $orderData['payment_method'])); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="order-items">
                        <h2>Order Items</h2>
                        <div class="items-list">
                            <?php foreach ($orderData['items'] as $item): ?>
                                <div class="order-item">
                                    <div class="item-image">
                                        <img src="<?php echo $item['image'] ?: 'assets/images/placeholder.jpg'; ?>" alt="<?php echo $item['name']; ?>">
                                    </div>
                                    <div class="item-details">
                                        <h3><?php echo $item['name']; ?></h3>
                                        <p>SKU: <?php echo $item['sku']; ?></p>
                                        <div class="item-meta">
                                            <span>Quantity: <?php echo $item['quantity']; ?></span>
                                            <span>Price: <?php echo formatPrice($item['price']); ?></span>
                                        </div>
                                    </div>
                                    <div class="item-total">
                                        <?php echo formatPrice($item['price'] * $item['quantity']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="addresses">
                        <div class="address-section">
                            <h3><i class="fas fa-truck"></i> Shipping Address</h3>
                            <div class="address-details">
                                <p><strong><?php echo $shippingAddress['name']; ?></strong></p>
                                <p><?php echo $shippingAddress['address']; ?></p>
                                <p><?php echo $shippingAddress['city']; ?>, <?php echo $shippingAddress['state']; ?> <?php echo $shippingAddress['zip_code']; ?></p>
                                <p><?php echo $shippingAddress['country']; ?></p>
                                <p>Phone: <?php echo $shippingAddress['phone']; ?></p>
                            </div>
                        </div>
                        
                        <div class="address-section">
                            <h3><i class="fas fa-credit-card"></i> Billing Address</h3>
                            <div class="address-details">
                                <p><strong><?php echo $billingAddress['name']; ?></strong></p>
                                <p><?php echo $billingAddress['address']; ?></p>
                                <p><?php echo $billingAddress['city']; ?>, <?php echo $billingAddress['state']; ?> <?php echo $billingAddress['zip_code']; ?></p>
                                <p><?php echo $billingAddress['country']; ?></p>
                                <p>Phone: <?php echo $billingAddress['phone']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="confirmation-actions">
                    <a href="orders.php" class="btn btn-outline">
                        <i class="fas fa-list"></i>
                        View All Orders
                    </a>
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-home"></i>
                        Continue Shopping
                    </a>
                    <button class="btn btn-secondary" onclick="window.print()">
                        <i class="fas fa-print"></i>
                        Print Order
                    </button>
                </div>
                
                <div class="next-steps">
                    <h3>What's Next?</h3>
                    <div class="steps-grid">
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <h4>Order Confirmation</h4>
                            <p>You'll receive an email confirmation shortly with your order details.</p>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-cog"></i>
                            </div>
                            <h4>Processing</h4>
                            <p>We'll prepare your order and get it ready for shipment.</p>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-shipping-fast"></i>
                            </div>
                            <h4>Shipping</h4>
                            <p>Your order will be shipped and you'll receive tracking information.</p>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-home"></i>
                            </div>
                            <h4>Delivery</h4>
                            <p>Your order will be delivered to your specified address.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <style>
        .order-confirmation {
            padding: 2rem 0;
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .confirmation-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .success-icon {
            font-size: 4rem;
            color: #27ae60;
            margin-bottom: 1rem;
        }
        
        .confirmation-header h1 {
            font-size: 2.5rem;
            color: #333;
            margin-bottom: 1rem;
        }
        
        .confirmation-header p {
            font-size: 1.125rem;
            color: #666;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .order-details {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .order-details h2 {
            margin-bottom: 1.5rem;
            color: #333;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .info-item label {
            font-weight: 500;
            color: #666;
            font-size: 14px;
        }
        
        .order-number {
            font-weight: 700;
            color: #667eea;
            font-size: 1.125rem;
        }
        
        .status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-processing {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-shipped {
            background: #d4edda;
            color: #155724;
        }
        
        .status-delivered {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-paid {
            background: #d4edda;
            color: #155724;
        }
        
        .total-amount {
            font-weight: 700;
            color: #667eea;
            font-size: 1.25rem;
        }
        
        .items-list {
            margin-bottom: 2rem;
        }
        
        .order-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 80px;
            height: 80px;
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
        
        .item-details h3 {
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }
        
        .item-details p {
            font-size: 14px;
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .item-meta {
            display: flex;
            gap: 1rem;
            font-size: 14px;
            color: #666;
        }
        
        .item-total {
            font-weight: 700;
            color: #333;
        }
        
        .addresses {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        .address-section h3 {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            color: #333;
        }
        
        .address-details {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
        }
        
        .address-details p {
            margin-bottom: 0.5rem;
        }
        
        .confirmation-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-bottom: 3rem;
            flex-wrap: wrap;
        }
        
        .next-steps {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 2rem;
        }
        
        .next-steps h3 {
            text-align: center;
            margin-bottom: 2rem;
            color: #333;
        }
        
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }
        
        .step {
            text-align: center;
        }
        
        .step-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
        }
        
        .step h4 {
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .step p {
            font-size: 14px;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .confirmation-header h1 {
                font-size: 2rem;
            }
            
            .order-item {
                flex-direction: column;
                text-align: center;
            }
            
            .item-details {
                text-align: center;
            }
            
            .confirmation-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .confirmation-actions .btn {
                width: 100%;
                max-width: 300px;
            }
        }
        
        @media print {
            .header,
            .confirmation-actions,
            .next-steps {
                display: none;
            }
            
            .order-confirmation {
                padding: 0;
            }
        }
    </style>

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
