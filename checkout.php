<?php
require_once 'config/database.php';
require_once 'classes/Cart.php';
require_once 'classes/Order.php';
require_once 'classes/User.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('products.php');
}

$cart = new Cart();
$order = new Order();
$user = new User();

// Get user data
$userData = $user->getUserById($_SESSION['user_id']);

// Get cart items
$cartItems = $cart->getCartItems($_SESSION['user_id']);
$cartTotal = $cart->getCartTotal($_SESSION['user_id']);

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    $orderData = [
        'total_amount' => $cartTotal['total'],
        'shipping_address' => json_encode([
            'name' => sanitize($_POST['shipping_name']),
            'address' => sanitize($_POST['shipping_address']),
            'city' => sanitize($_POST['shipping_city']),
            'state' => sanitize($_POST['shipping_state']),
            'zip_code' => sanitize($_POST['shipping_zip']),
            'country' => sanitize($_POST['shipping_country']),
            'phone' => sanitize($_POST['shipping_phone'])
        ]),
        'billing_address' => json_encode([
            'name' => sanitize($_POST['billing_name']),
            'address' => sanitize($_POST['billing_address']),
            'city' => sanitize($_POST['billing_city']),
            'state' => sanitize($_POST['billing_state']),
            'zip_code' => sanitize($_POST['billing_zip']),
            'country' => sanitize($_POST['billing_country']),
            'phone' => sanitize($_POST['billing_phone'])
        ]),
        'payment_method' => sanitize($_POST['payment_method']),
        'shipping_cost' => 0, // Free shipping for now
        'tax_amount' => 0, // No tax for now
        'notes' => sanitize($_POST['notes'] ?? ''),
        'items' => array_map(function($item) {
            return [
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price' => $item['discount_price'] ?: $item['price']
            ];
        }, $cartItems)
    ];
    
    $result = $order->createOrder($_SESSION['user_id'], $orderData);
    
    if ($result['success']) {
        // Clear cart
        $cart->clearCart($_SESSION['user_id']);
        
        // Redirect to order confirmation
        redirect("order-confirmation.php?order_id=" . $result['order_id']);
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - LuxeLane</title>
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
                    <div class="progress-step active">
                        <i class="fas fa-credit-card"></i>
                        <span>Checkout</span>
                    </div>
                    <div class="progress-step">
                        <i class="fas fa-check"></i>
                        <span>Complete</span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="checkout-page">
                <div class="checkout-content">
                    <div class="checkout-form">
                        <h2>Checkout</h2>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-error">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="checkoutForm">
                            <input type="hidden" name="action" value="checkout">
                            
                            <!-- Shipping Information -->
                            <div class="form-section">
                                <h3><i class="fas fa-truck"></i> Shipping Information</h3>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="shipping_name">Full Name *</label>
                                        <input type="text" id="shipping_name" name="shipping_name" 
                                               value="<?php echo $userData['first_name'] . ' ' . $userData['last_name']; ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="shipping_phone">Phone *</label>
                                        <input type="tel" id="shipping_phone" name="shipping_phone" 
                                               value="<?php echo $userData['phone']; ?>" required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="shipping_address">Address *</label>
                                    <input type="text" id="shipping_address" name="shipping_address" 
                                           value="<?php echo $userData['address']; ?>" required>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="shipping_city">City *</label>
                                        <input type="text" id="shipping_city" name="shipping_city" 
                                               value="<?php echo $userData['city']; ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="shipping_state">State *</label>
                                        <input type="text" id="shipping_state" name="shipping_state" 
                                               value="<?php echo $userData['state']; ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="shipping_zip">ZIP Code *</label>
                                        <input type="text" id="shipping_zip" name="shipping_zip" 
                                               value="<?php echo $userData['zip_code']; ?>" required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="shipping_country">Country *</label>
                                    <select id="shipping_country" name="shipping_country" required>
                                        <option value="US" <?php echo $userData['country'] === 'US' ? 'selected' : ''; ?>>United States</option>
                                        <option value="CA" <?php echo $userData['country'] === 'CA' ? 'selected' : ''; ?>>Canada</option>
                                        <option value="UK" <?php echo $userData['country'] === 'UK' ? 'selected' : ''; ?>>United Kingdom</option>
                                        <option value="AU" <?php echo $userData['country'] === 'AU' ? 'selected' : ''; ?>>Australia</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Billing Information -->
                            <div class="form-section">
                                <h3><i class="fas fa-credit-card"></i> Billing Information</h3>
                                <div class="form-group">
                                    <label class="checkbox-label">
                                        <input type="checkbox" id="same_as_shipping">
                                        <span class="checkmark"></span>
                                        Same as shipping address
                                    </label>
                                </div>
                                <div class="billing-fields">
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="billing_name">Full Name *</label>
                                            <input type="text" id="billing_name" name="billing_name" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="billing_phone">Phone *</label>
                                            <input type="tel" id="billing_phone" name="billing_phone" required>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="billing_address">Address *</label>
                                        <input type="text" id="billing_address" name="billing_address" required>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="billing_city">City *</label>
                                            <input type="text" id="billing_city" name="billing_city" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="billing_state">State *</label>
                                            <input type="text" id="billing_state" name="billing_state" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="billing_zip">ZIP Code *</label>
                                            <input type="text" id="billing_zip" name="billing_zip" required>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="billing_country">Country *</label>
                                        <select id="billing_country" name="billing_country" required>
                                            <option value="US">United States</option>
                                            <option value="CA">Canada</option>
                                            <option value="UK">United Kingdom</option>
                                            <option value="AU">Australia</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Payment Method -->
                            <div class="form-section">
                                <h3><i class="fas fa-payment"></i> Payment Method</h3>
                                <div class="payment-methods">
                                    <label class="payment-method">
                                        <input type="radio" name="payment_method" value="credit_card" checked>
                                        <div class="payment-option">
                                            <i class="fas fa-credit-card"></i>
                                            <span>Credit Card</span>
                                        </div>
                                    </label>
                                    <label class="payment-method">
                                        <input type="radio" name="payment_method" value="paypal">
                                        <div class="payment-option">
                                            <i class="fab fa-paypal"></i>
                                            <span>PayPal</span>
                                        </div>
                                    </label>
                                    <label class="payment-method">
                                        <input type="radio" name="payment_method" value="bank_transfer">
                                        <div class="payment-option">
                                            <i class="fas fa-university"></i>
                                            <span>Bank Transfer</span>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Order Notes -->
                            <div class="form-section">
                                <h3><i class="fas fa-sticky-note"></i> Order Notes</h3>
                                <div class="form-group">
                                    <label for="notes">Special Instructions (Optional)</label>
                                    <textarea id="notes" name="notes" rows="4" placeholder="Any special instructions for your order..."></textarea>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg btn-block">
                                <i class="fas fa-lock"></i>
                                Complete Order
                            </button>
                        </form>
                    </div>
                    
                    <div class="order-summary">
                        <h3>Order Summary</h3>
                        
                        <div class="order-items">
                            <?php foreach ($cartItems as $item): ?>
                                <div class="order-item">
                                    <div class="item-image">
                                        <img src="<?php echo $item['image'] ?: 'assets/images/placeholder.jpg'; ?>" alt="<?php echo $item['name']; ?>">
                                    </div>
                                    <div class="item-details">
                                        <h4><?php echo $item['name']; ?></h4>
                                        <p>SKU: <?php echo $item['sku']; ?></p>
                                        <div class="item-price">
                                            <span class="quantity">Qty: <?php echo $item['quantity']; ?></span>
                                            <span class="price"><?php echo formatPrice(($item['discount_price'] ?: $item['price']) * $item['quantity']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="order-totals">
                            <div class="total-row">
                                <span>Subtotal:</span>
                                <span><?php echo formatPrice($cartTotal['total']); ?></span>
                            </div>
                            <div class="total-row">
                                <span>Shipping:</span>
                                <span>FREE</span>
                            </div>
                            <div class="total-row">
                                <span>Tax:</span>
                                <span>$0.00</span>
                            </div>
                            <div class="total-row total">
                                <span>Total:</span>
                                <span><?php echo formatPrice($cartTotal['total']); ?></span>
                            </div>
                        </div>
                        
                        <div class="security-badge">
                            <i class="fas fa-shield-alt"></i>
                            <span>Secure Checkout</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <style>
        .checkout-page {
            padding: 2rem 0;
        }
        
        .checkout-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 3rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .checkout-progress {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .progress-step {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            background: #f8f9fa;
            color: #666;
            font-size: 14px;
        }
        
        .progress-step.active {
            background: #667eea;
            color: white;
        }
        
        .progress-step.completed {
            background: #27ae60;
            color: white;
        }
        
        .form-section {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }
        
        .form-section h3 {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            color: #333;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            font-weight: 500;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }
        
        .payment-method {
            cursor: pointer;
        }
        
        .payment-method input {
            display: none;
        }
        
        .payment-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            padding: 1.5rem;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .payment-method input:checked + .payment-option {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .payment-option i {
            font-size: 1.5rem;
            color: #667eea;
        }
        
        .order-summary {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            height: fit-content;
            position: sticky;
            top: 2rem;
        }
        
        .order-item {
            display: flex;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #e1e5e9;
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
        
        .item-details h4 {
            font-size: 14px;
            margin-bottom: 0.25rem;
        }
        
        .item-details p {
            font-size: 12px;
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .item-price {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            font-weight: 500;
        }
        
        .order-totals {
            margin: 1.5rem 0;
            padding-top: 1rem;
            border-top: 1px solid #e1e5e9;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .total-row.total {
            font-size: 1.25rem;
            font-weight: 700;
            color: #667eea;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e1e5e9;
        }
        
        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            color: #27ae60;
            font-weight: 500;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        
        @media (max-width: 768px) {
            .checkout-content {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .checkout-progress {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .progress-step {
                width: 100%;
                justify-content: center;
            }
        }
    </style>

    <script>
        // Same as shipping address functionality
        document.getElementById('same_as_shipping').addEventListener('change', function() {
            const billingFields = document.querySelector('.billing-fields');
            const shippingInputs = document.querySelectorAll('[name^="shipping_"]');
            const billingInputs = document.querySelectorAll('[name^="billing_"]');
            
            if (this.checked) {
                billingFields.style.display = 'none';
                billingInputs.forEach(input => input.removeAttribute('required'));
            } else {
                billingFields.style.display = 'block';
                billingInputs.forEach(input => input.setAttribute('required', 'required'));
            }
        });
        
        // Copy shipping to billing
        document.getElementById('same_as_shipping').addEventListener('change', function() {
            if (this.checked) {
                const shippingInputs = document.querySelectorAll('[name^="shipping_"]');
                const billingInputs = document.querySelectorAll('[name^="billing_"]');
                
                shippingInputs.forEach((shippingInput, index) => {
                    if (billingInputs[index]) {
                        billingInputs[index].value = shippingInput.value;
                    }
                });
            }
        });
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
