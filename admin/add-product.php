<?php
require_once '../config/database.php';
require_once '../classes/Product.php';
require_once '../classes/Category.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$product = new Product();
$category = new Category();

$isEdit = isset($_GET['id']);
$productId = $isEdit ? (int)$_GET['id'] : 0;
$productData = null;

if ($isEdit) {
    $productData = $product->getProductById($productId);
    if (!$productData) {
        redirect('products.php');
    }
}

$categories = $category->getAll();
$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = (float)$_POST['price'];
    $discountPrice = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
    $stockQuantity = (int)$_POST['stock_quantity'];
    $categoryId = (int)$_POST['category_id'];
    $status = $_POST['status'];
    $primaryImage = $_POST['primary_image'] ?? '';
    $images = $_POST['images'] ?? [];
    
    // Validation
    $errors = [];
    if (empty($name)) $errors[] = 'Product name is required';
    if (empty($description)) $errors[] = 'Product description is required';
    if ($price <= 0) $errors[] = 'Price must be greater than 0';
    if ($discountPrice && $discountPrice >= $price) $errors[] = 'Discount price must be less than regular price';
    if ($stockQuantity < 0) $errors[] = 'Stock quantity cannot be negative';
    if (empty($categoryId)) $errors[] = 'Category is required';
    
    if (empty($errors)) {
        $data = [
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'discount_price' => $discountPrice,
            'stock_quantity' => $stockQuantity,
            'category_id' => $categoryId,
            'status' => $status,
            'primary_image' => $primaryImage,
            'images' => $images
        ];
        
        if ($isEdit) {
            if ($product->update($productId, $data)) {
                $message = 'Product updated successfully.';
                $messageType = 'success';
                $productData = $product->getProductById($productId); // Refresh data
            } else {
                $message = 'Failed to update product.';
                $messageType = 'error';
            }
        } else {
            if ($product->create($data)) {
                $message = 'Product created successfully.';
                $messageType = 'success';
                // Clear form data
                $name = $description = $primaryImage = '';
                $price = $discountPrice = $stockQuantity = 0;
                $categoryId = 0;
                $status = 'active';
                $images = [];
            } else {
                $message = 'Failed to create product.';
                $messageType = 'error';
            }
        }
    } else {
        $message = implode('<br>', $errors);
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isEdit ? 'Edit' : 'Add'; ?> Product - LuxeLane Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="../index.php">
                        <img src="../assets/logo.png" alt="LuxeLane" style="height: 44px; width: 140px; display: block;">
                    </a>
                </div>
                <div class="user-actions">
                    <div class="action-item">
                        <a href="../index.php" class="action-link">
                            <i class="fas fa-home"></i>
                            <span class="action-text">View Store</span>
                        </a>
                    </div>
                    <div class="action-item user-menu">
                        <div class="dropdown">
                            <button class="dropdown-toggle">
                                <i class="fas fa-user"></i>
                                <span class="action-text"><?php echo $_SESSION['first_name']; ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="dropdown-menu">
                                <a href="../profile.php" class="dropdown-item">
                                    <i class="fas fa-user"></i> Profile
                                </a>
                                <div class="dropdown-divider"></div>
                                <a href="#" id="logoutBtnAdmin" class="dropdown-item">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="admin-dashboard">
            <!-- Sidebar -->
            <aside class="admin-sidebar">
                <nav class="admin-nav">
                    <a href="index.php" class="nav-item">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="products.php" class="nav-item active">
                        <i class="fas fa-box"></i>
                        <span>Products</span>
                    </a>
                    <a href="categories.php" class="nav-item">
                        <i class="fas fa-tags"></i>
                        <span>Categories</span>
                    </a>
                    <a href="orders.php" class="nav-item">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Orders</span>
                    </a>
                        <a href="customers.php" class="nav-item">
                            <i class="fas fa-users"></i>
                            <span>Customers</span>
                        </a>
                </nav>
            </aside>

            <!-- Main Content -->
            <div class="admin-content">
                <div class="page-header">
                    <div class="page-title">
                        <h1><?php echo $isEdit ? 'Edit Product' : 'Add New Product'; ?></h1>
                        <p><?php echo $isEdit ? 'Update product information' : 'Create a new product for your store'; ?></p>
                    </div>
                    <div class="page-actions">
                        <a href="products.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i>
                            Back to Products
                        </a>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <!-- Product Form -->
                <div class="form-section">
                    <form method="POST" class="product-form">
                        <div class="form-grid">
                            <!-- Basic Information -->
                            <div class="form-group">
                                <label for="name">Product Name *</label>
                                <input type="text" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($productData['name'] ?? $name ?? ''); ?>" 
                                       required class="form-input">
                            </div>

                            <div class="form-group">
                                <label for="category_id">Category *</label>
                                <select id="category_id" name="category_id" required class="form-select">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" 
                                                <?php echo ($productData['category_id'] ?? $categoryId ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group full-width">
                                <label for="description">Description *</label>
                                <textarea id="description" name="description" rows="4" required class="form-textarea"><?php echo htmlspecialchars($productData['description'] ?? $description ?? ''); ?></textarea>
                            </div>

                            <!-- Pricing -->
                            <div class="form-group">
                                <label for="price">Price *</label>
                                <input type="number" id="price" name="price" step="0.01" min="0" 
                                       value="<?php echo $productData['price'] ?? $price ?? ''; ?>" 
                                       required class="form-input">
                            </div>

                            <div class="form-group">
                                <label for="discount_price">Discount Price</label>
                                <input type="number" id="discount_price" name="discount_price" step="0.01" min="0" 
                                       value="<?php echo $productData['discount_price'] ?? $discountPrice ?? ''; ?>" 
                                       class="form-input">
                                <small class="form-help">Leave empty if no discount</small>
                            </div>

                            <!-- Inventory -->
                            <div class="form-group">
                                <label for="stock_quantity">Stock Quantity *</label>
                                <input type="number" id="stock_quantity" name="stock_quantity" min="0" 
                                       value="<?php echo $productData['stock_quantity'] ?? $stockQuantity ?? ''; ?>" 
                                       required class="form-input">
                            </div>

                            <div class="form-group">
                                <label for="status">Status *</label>
                                <select id="status" name="status" required class="form-select">
                                    <option value="active" <?php echo ($productData['status'] ?? $status ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($productData['status'] ?? $status ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>

                            <!-- Images -->
                            <div class="form-group full-width">
                                <label for="primary_image">Primary Image URL</label>
                                <input type="url" id="primary_image" name="primary_image" 
                                       value="<?php 
                                       $primaryImageUrl = $productData['primary_image'] ?? $primaryImage ?? '';
                                       if (empty($primaryImageUrl) && !empty($productData['images'])) {
                                           foreach ($productData['images'] as $img) {
                                               if (is_array($img) && ($img['is_primary'] ?? false)) {
                                                   $primaryImageUrl = $img['image_url'] ?? '';
                                                   break;
                                               }
                                           }
                                       }
                                       echo htmlspecialchars($primaryImageUrl); 
                                       ?>" 
                                       class="form-input">
                                <small class="form-help">Enter the URL of the main product image</small>
                            </div>

                            <div class="form-group full-width">
                                <label>Additional Images</label>
                                <div id="images-container">
                                    <?php 
                                    $productImages = $productData['images'] ?? $images ?? [];
                                    if (empty($productImages)) {
                                        $productImages = [''];
                                    }
                                    foreach ($productImages as $index => $image): 
                                        // Handle both string URLs and image objects
                                        $imageUrl = is_array($image) ? ($image['image_url'] ?? '') : $image;
                                    ?>
                                        <div class="image-input-group">
                                            <input type="url" name="images[]" 
                                                   value="<?php echo htmlspecialchars($imageUrl); ?>" 
                                                   placeholder="Image URL" class="form-input">
                                            <button type="button" class="btn btn-outline btn-sm remove-image" 
                                                    <?php echo count($productImages) <= 1 ? 'style="display:none;"' : ''; ?>>
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" id="add-image" class="btn btn-outline btn-sm">
                                    <i class="fas fa-plus"></i>
                                    Add Image
                                </button>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i>
                                <?php echo $isEdit ? 'Update Product' : 'Create Product'; ?>
                            </button>
                            <a href="products.php" class="btn btn-outline btn-lg">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <style>
        .admin-dashboard {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 2rem;
            min-height: calc(100vh - 80px);
        }

        .admin-sidebar {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            padding: 1.5rem;
            height: fit-content;
        }

        .admin-nav {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            color: var(--text-medium);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .nav-item:hover,
        .nav-item.active {
            background: var(--primary-orange-light);
            color: var(--primary-orange);
        }

        .admin-content {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            padding: 2rem;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-light);
        }

        .page-title h1 {
            font-size: 1.75rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .page-title p {
            color: var(--text-medium);
        }

        .form-section {
            margin-top: 2rem;
        }

        .product-form {
            max-width: 800px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .form-input,
        .form-select,
        .form-textarea {
            padding: 0.75rem;
            border: 2px solid var(--border-light);
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary-orange);
        }

        .form-textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-help {
            font-size: 0.75rem;
            color: var(--text-medium);
            margin-top: 0.25rem;
        }

        .image-input-group {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }

        .image-input-group .form-input {
            flex: 1;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border-light);
        }

        .btn-lg {
            padding: 1rem 2rem;
            font-size: 1rem;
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

        @media (max-width: 768px) {
            .admin-dashboard {
                grid-template-columns: 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }
        }
    </style>

    <script src="../assets/js/main.js"></script>
    <script>
        // Set login state for JavaScript
        document.body.classList.add('logged-in');
        window.user = {
            id: <?php echo $_SESSION['user_id']; ?>,
            name: '<?php echo $_SESSION['first_name']; ?>',
            email: '<?php echo $_SESSION['email']; ?>'
        };

        // Image management
        document.addEventListener('DOMContentLoaded', function() {
            const addImageBtn = document.getElementById('add-image');
            const imagesContainer = document.getElementById('images-container');

            addImageBtn.addEventListener('click', function() {
                const imageGroup = document.createElement('div');
                imageGroup.className = 'image-input-group';
                imageGroup.innerHTML = `
                    <input type="url" name="images[]" placeholder="Image URL" class="form-input">
                    <button type="button" class="btn btn-outline btn-sm remove-image">
                        <i class="fas fa-trash"></i>
                    </button>
                `;
                imagesContainer.appendChild(imageGroup);
                updateRemoveButtons();
            });

            imagesContainer.addEventListener('click', function(e) {
                if (e.target.closest('.remove-image')) {
                    e.target.closest('.image-input-group').remove();
                    updateRemoveButtons();
                }
            });

            function updateRemoveButtons() {
                const imageGroups = imagesContainer.querySelectorAll('.image-input-group');
                const removeButtons = imagesContainer.querySelectorAll('.remove-image');
                
                removeButtons.forEach(btn => {
                    btn.style.display = imageGroups.length <= 1 ? 'none' : 'block';
                });
            }
        });
        
        // Handle logout functionality
        document.addEventListener('DOMContentLoaded', function() {
            const logoutBtn = document.getElementById('logoutBtnAdmin');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    if (confirm('Are you sure you want to logout?')) {
                        // Use AJAX logout to properly destroy session
                        handleAdminLogout();
                    }
                });
            }
        });

        // Admin logout function
        async function handleAdminLogout() {
            try {
                const formData = new FormData();
                formData.append('action', 'logout');

                const response = await fetch('../auth.php', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const responseText = await response.text();
                
                let result;
                try {
                    result = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    throw new Error('Invalid JSON response from server');
                }
                
                if (result.success) {
                    // Clear JavaScript user data immediately
                    window.user = null;
                    document.body.classList.remove('logged-in');
                    
                    // Redirect to homepage immediately
                    window.location.replace('https://php-d5b13.wasmer.app/');
                } else {
                    alert('Logout failed: ' + (result.message || 'Unknown error occurred'));
                }
            } catch (error) {
                console.error('Logout error:', error);
                // Even if there's an error, redirect to homepage
                window.location.replace('https://php-d5b13.wasmer.app/');
            }
        }
    </script>
</body>
</html>
