<?php
require_once 'config/database.php';
require_once 'classes/Product.php';
require_once 'classes/Category.php';

// Helper function for category icons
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

$product = new Product();
$category = new Category();


// Get parameters
$categoryId = $_GET['category'] ?? null;
$search = $_GET['search'] ?? null;
$page = $_GET['page'] ?? 1;
$sort = $_GET['sort'] ?? 'newest';
$maxPrice = $_GET['max_price'] ?? null;
$brands = $_GET['brands'] ?? null;
$limit = 12;
$offset = ($page - 1) * $limit;

// Parse brands if provided
if ($brands) {
    $brands = explode(',', $brands);
    $brands = array_filter(array_map('trim', $brands));
}

// Get products using Product class methods
$products = $product->getAllProducts($limit, $offset, $categoryId, $search, null, $sort, $maxPrice, $brands);
$totalProducts = $product->getProductCount($categoryId, $search, $maxPrice, $brands);

// Fallback: If no products found, try direct database query
if (empty($products)) {
    $conn = getDB();
    if ($conn) {
        $sql = "SELECT p.*, c.name as category_name, pi.image_url as primary_image 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1 
                WHERE p.status = 'active'";
        
        $params = [];
        
        if ($categoryId) {
            // Check if this is a main category (1-5) and include subcategories
            if ($categoryId >= 1 && $categoryId <= 5) {
                $sql .= " AND (p.category_id = ? OR c.parent_id = ?)";
                $params[] = $categoryId;
                $params[] = $categoryId;
            } else {
                $sql .= " AND p.category_id = ?";
                $params[] = $categoryId;
            }
        }
        
        if ($search) {
            $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if ($maxPrice !== null) {
            $sql .= " AND p.price <= ?";
            $params[] = $maxPrice;
        }
        
        if ($brands !== null && is_array($brands) && !empty($brands)) {
            $placeholders = str_repeat('?,', count($brands) - 1) . '?';
            $sql .= " AND p.brand IN ($placeholders)";
            $params = array_merge($params, $brands);
        }
        
        // Add sorting
        switch ($sort) {
            case 'oldest':
                $sql .= " ORDER BY p.created_at ASC";
                break;
            case 'price_low':
                $sql .= " ORDER BY p.price ASC";
                break;
            case 'price_high':
                $sql .= " ORDER BY p.price DESC";
                break;
            case 'name_asc':
                $sql .= " ORDER BY p.name ASC";
                break;
            case 'name_desc':
                $sql .= " ORDER BY p.name DESC";
                break;
            case 'newest':
            default:
                $sql .= " ORDER BY p.created_at DESC";
                break;
        }
        
        $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();
        
        // Get total count
        $countSql = "SELECT COUNT(*) as count FROM products WHERE status = 'active'";
        $countParams = [];
        
        if ($categoryId) {
            // Check if this is a main category (1-5) and include subcategories
            if ($categoryId >= 1 && $categoryId <= 5) {
                $countSql .= " AND (category_id = ? OR category_id IN (SELECT id FROM categories WHERE parent_id = ?))";
                $countParams[] = $categoryId;
                $countParams[] = $categoryId;
            } else {
                $countSql .= " AND category_id = ?";
                $countParams[] = $categoryId;
            }
        }
        
        if ($search) {
            $countSql .= " AND (name LIKE ? OR description LIKE ? OR brand LIKE ?)";
            $searchTerm = "%$search%";
            $countParams[] = $searchTerm;
            $countParams[] = $searchTerm;
            $countParams[] = $searchTerm;
        }
        
        if ($maxPrice !== null) {
            $countSql .= " AND price <= ?";
            $countParams[] = $maxPrice;
        }
        
        if ($brands !== null && is_array($brands) && !empty($brands)) {
            $placeholders = str_repeat('?,', count($brands) - 1) . '?';
            $countSql .= " AND brand IN ($placeholders)";
            $countParams = array_merge($countParams, $brands);
        }
        
        $stmt = $conn->prepare($countSql);
        $stmt->execute($countParams);
        $totalProducts = $stmt->fetch()['count'];
    }
}


if ($search) {
    $pageTitle = "Search Results for \"$search\"";
} elseif ($categoryId) {
    $categoryData = $category->getCategoryById($categoryId);
    $pageTitle = $categoryData ? $categoryData['name'] : 'Products';
} else {
    $pageTitle = 'All Products';
}


// Get categories for sidebar
$categories = $category->getAllCategories();

// Calculate pagination
$totalPages = ceil($totalProducts / $limit);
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
                        <input type="text" id="searchInput" name="search" placeholder="Search products..." 
                               value="<?php echo htmlspecialchars($search ?? ''); ?>" class="search-input">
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
            <div class="products-page">
                <!-- Breadcrumb -->
                <nav class="breadcrumb">
                    <a href="index.php">Home</a>
                    <i class="fas fa-chevron-right"></i>
                    <span><?php echo $pageTitle; ?></span>
                </nav>

                <div class="products-content">
                    <!-- Sidebar -->
                    <aside class="products-sidebar">
                        <div class="sidebar-section">
                            <h3>Categories</h3>
                            <ul class="category-list">
                                <li><a href="products.php" class="<?php echo !$categoryId ? 'active' : ''; ?>">All Products</a></li>
                                <?php foreach ($categories as $cat): ?>
                                    <li>
                                        <a href="products.php?category=<?php echo $cat['id']; ?>" 
                                           class="<?php echo $categoryId == $cat['id'] ? 'active' : ''; ?>">
                                            <?php echo $cat['name']; ?>
                                        </a>
                                        <?php if (!empty($cat['subcategories'])): ?>
                                            <ul class="subcategory-list">
                                                <?php foreach ($cat['subcategories'] as $subcat): ?>
                                                    <li>
                                                        <a href="products.php?category=<?php echo $subcat['id']; ?>" 
                                                           class="<?php echo $categoryId == $subcat['id'] ? 'active' : ''; ?>">
                                                            <?php echo $subcat['name']; ?>
                                                        </a>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <div class="sidebar-section">
                            <h3>Price Range</h3>
                            <div class="price-filter">
                                <input type="range" id="priceRange" min="0" max="1000" 
                                       value="<?php echo $maxPrice ?: '1000'; ?>" class="price-slider">
                                <div class="price-values">
                                    <span>$0</span>
                                    <span id="maxPrice">$<?php echo $maxPrice ?: '1000'; ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="sidebar-section">
                            <h3>Brand</h3>
                            <div class="brand-filter">
                                <?php 
                                $availableBrands = ['ModernHome', 'StyleCo', 'FashionPlus', 'SportMax'];
                                $selectedBrands = $brands ?: [];
                                foreach ($availableBrands as $brand): 
                                ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" value="<?php echo $brand; ?>" 
                                           <?php echo in_array($brand, $selectedBrands) ? 'checked' : ''; ?>>
                                    <span class="checkmark"></span>
                                    <?php echo $brand; ?>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <?php if ($search || $categoryId || $maxPrice || $brands): ?>
                        <div class="sidebar-section">
                            <button id="clearFilters" class="btn btn-outline btn-full">Clear All Filters</button>
                        </div>
                        <?php endif; ?>
                    </aside>

                    <!-- Main Content -->
                    <div class="products-main">
                        <!-- Page Header -->
                        <div class="page-header">
                            <h1><?php echo $pageTitle; ?></h1>
                            <p><?php echo $totalProducts; ?> products found</p>
                        </div>

                        <!-- Filters and Sort -->
                        <div class="products-toolbar">
                            <div class="view-options">
                                <button class="view-btn active" data-view="grid">
                                    <i class="fas fa-th"></i>
                                </button>
                            </div>
                            
                            <div class="sort-options">
                                <label for="sortSelect">Sort by:</label>
                                <select id="sortSelect" class="sort-select">
                                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                                    <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest</option>
                                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
                                </select>
                            </div>
                        </div>

                        <!-- Products Grid -->
                        <div class="products-grid" id="productsGrid">
                            <?php if (empty($products)): ?>
                                <div class="no-products">
                                    <i class="fas fa-search"></i>
                                    <h3>No products found</h3>
                                    <p>Try adjusting your search or filter criteria</p>
                                    <a href="products.php" class="btn btn-primary">View All Products</a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($products as $product): ?>
                                    <div class="product-card">
                                        <div class="product-image">
                                            <img src="<?php echo $product['primary_image'] ?: 'assets/images/placeholder.jpg'; ?>" 
                                                 alt="<?php echo $product['name']; ?>">
                                            <?php if ($product['discount_price']): ?>
                                                <div class="product-badge">
                                                    -<?php echo calculateDiscount($product['price'], $product['discount_price']); ?>%
                                                </div>
                                            <?php endif; ?>
                                            <div class="product-actions">
                                                <button class="action-btn wishlist-btn" data-product-id="<?php echo $product['id']; ?>" title="Add to Wishlist">
                                                    <i class="far fa-heart"></i>
                                                </button>
                                                <a href="product-details.php?id=<?php echo $product['id']; ?>" class="action-btn" title="Quick View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </div>
                                        <div class="product-info">
                                            <div class="product-category"><?php echo $product['category_name'] ?: 'Uncategorized'; ?></div>
                                            <h3 class="product-title">
                                                <a href="product-details.php?id=<?php echo $product['id']; ?>">
                                                    <?php echo $product['name']; ?>
                                                </a>
                                            </h3>
                                            <div class="product-price">
                                                <span class="price-current"><?php echo formatPrice($product['discount_price'] ?: $product['price']); ?></span>
                                                <?php if ($product['discount_price']): ?>
                                                    <span class="price-original"><?php echo formatPrice($product['price']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="product-rating">
                                                <div class="stars">★★★★★</div>
                                                <span class="rating-text">(4.5)</span>
                                            </div>
                                            <button class="add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                                Add to Cart
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="page-btn">
                                        <i class="fas fa-chevron-left"></i>
                                        Previous
                                    </a>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                                       class="page-btn <?php echo $i === $page ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="page-btn">
                                        Next
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <style>
        .products-page {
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
        
        .products-content {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 2rem;
        }
        
        .products-sidebar {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            padding: 1.5rem;
            height: fit-content;
            position: sticky;
            top: 2rem;
        }
        
        .sidebar-section {
            margin-bottom: 2rem;
        }
        
        .sidebar-section:last-child {
            margin-bottom: 0;
        }
        
        .sidebar-section h3 {
            font-size: 1.125rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }
        
        .category-list {
            list-style: none;
        }
        
        .category-list li {
            margin-bottom: 0.5rem;
        }
        
        .category-list a {
            display: block;
            padding: 0.5rem 0;
            color: var(--text-medium);
            transition: color 0.3s ease;
        }
        
        .category-list a:hover,
        .category-list a.active {
            color: var(--primary-orange);
        }
        
        .subcategory-list {
            margin-left: 1rem;
            margin-top: 0.5rem;
        }
        
        .subcategory-list a {
            font-size: 14px;
        }
        
        .price-filter {
            margin-bottom: 1rem;
        }
        
        .price-slider {
            width: 100%;
            margin-bottom: 0.5rem;
            -webkit-appearance: none;
            appearance: none;
            height: 6px;
            border-radius: 3px;
            background: var(--border-light);
            outline: none;
            transition: all 0.3s ease;
        }
        
        .price-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--primary-orange);
            cursor: pointer;
            border: 2px solid var(--white);
            box-shadow: 0 2px 6px var(--shadow-medium);
            transition: all 0.3s ease;
        }
        
        .price-slider::-webkit-slider-thumb:hover {
            background: var(--accent-blue);
            transform: scale(1.1);
        }
        
        .price-slider::-moz-range-thumb {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--primary-orange);
            cursor: pointer;
            border: 2px solid var(--white);
            box-shadow: 0 2px 6px var(--shadow-medium);
            transition: all 0.3s ease;
        }
        
        .price-slider::-moz-range-thumb:hover {
            background: var(--accent-blue);
            transform: scale(1.1);
        }
        
        .price-values {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            color: var(--text-dark);
            font-weight: 500;
        }
        
        .brand-filter {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-full {
            width: 100%;
            margin-top: 1rem;
        }
        
        .products-main {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-light);
            padding: 2rem;
        }
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .page-header p {
            color: var(--text-medium);
        }
        
        .products-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-light);
        }
        
        .view-options {
            display: flex;
            gap: 0.5rem;
        }
        
        .view-btn {
            width: 40px;
            height: 40px;
            border: 2px solid var(--border-light);
            background: var(--white);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .view-btn.active,
        .view-btn:hover {
            border-color: var(--primary-orange);
            color: var(--primary-orange);
        }
        
        .sort-options {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .sort-select {
            padding: 8px 12px;
            border: 2px solid var(--border-light);
            border-radius: 8px;
            background: var(--white);
            cursor: pointer;
            color: var(--text-dark);
            transition: all 0.3s ease;
        }
        
        .sort-select:hover,
        .sort-select:focus {
            border-color: var(--primary-orange);
            outline: none;
            box-shadow: 0 0 0 3px var(--shadow-light);
        }
        
        .no-products {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-light);
        }
        
        .no-products i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--text-muted);
        }
        
        .no-products h3 {
            margin-bottom: 0.5rem;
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
        

        @media (max-width: 768px) {
            .products-content {
                grid-template-columns: 1fr;
            }
            
            .products-sidebar {
                position: static;
                order: 2;
            }
            
            .products-toolbar {
                flex-direction: column;
                gap: 1rem;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }

            .nav-dropdown-menu {
                position: static;
                opacity: 1;
                visibility: visible;
                transform: none;
                box-shadow: none;
                border: none;
                background: rgba(255, 255, 255, 0.1);
                margin-top: 0.5rem;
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
            border-bottom: 1px solid var(--border-light);
        }

        .modal-header h2 {
            margin: 0;
            color: var(--text-dark);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-light);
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
            background: var(--neutral-light);
            color: var(--text-dark);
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
            color: var(--text-dark);
        }

        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid var(--border-light);
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--accent-blue);
        }

        .btn-full {
            width: 100%;
            margin-top: 1rem;
        }

        .auth-switch {
            text-align: center;
            margin-top: 1rem;
            color: var(--text-light);
        }

        .auth-switch a {
            color: var(--accent-blue);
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
            border-left: 4px solid var(--accent-blue);
        }

        .toast.show {
            transform: translateX(0);
            opacity: 1;
        }

        .toast.success {
            border-left-color: var(--accent-green);
        }

        .toast.error {
            border-left-color: var(--primary-orange);
        }

        .toast.warning {
            border-left-color: var(--accent-blue);
        }

        .toast-icon {
            font-size: 1.25rem;
            flex-shrink: 0;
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
            color: var(--text-dark);
            margin-bottom: 0.25rem;
        }

        .toast-message {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .toast-close {
            background: none;
            border: none;
            font-size: 1.25rem;
            cursor: pointer;
            color: var(--text-muted);
            padding: 0;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toast-close:hover {
            color: var(--text-light);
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
            border: 4px solid var(--border-light);
            border-top: 4px solid var(--accent-blue);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Wishlist Button States */
        .wishlist-btn.active {
            background: var(--primary-orange);
            color: white;
        }

        .wishlist-btn.active:hover {
            background: var(--primary-orange-hover);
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
        
        // Initialize wishlist buttons state
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (isLoggedIn()): ?>
                console.log('User is logged in, initializing wishlist...');
                // Check wishlist status for each product
                const wishlistButtons = document.querySelectorAll('.wishlist-btn');
                console.log('Found', wishlistButtons.length, 'wishlist buttons');
                wishlistButtons.forEach(async (button) => {
                    const productId = button.dataset.productId;
                    try {
                        console.log('Checking wishlist status for product:', productId);
                        const response = await fetch(`wishlist.php?action=check_wishlist&product_id=${productId}`);
                        const result = await response.json();
                        console.log('Wishlist check result:', result);
                        if (result.in_wishlist) {
                            button.classList.add('active');
                            button.querySelector('i').className = 'fas fa-heart';
                        }
                    } catch (error) {
                        console.error('Error checking wishlist status:', error);
                    }
                });
                
                // Update wishlist count
                updateWishlistCount();
            <?php else: ?>
                console.log('User is not logged in');
            <?php endif; ?>
            
            // Update cart count
            updateCartCount();
            
            // Initialize sort functionality
            initSorting();
            
            // Initialize filters
            initFilters();
            
            // Initialize clear filters button
            initClearFilters();
            
        });
        
        // Initialize sorting functionality
        function initSorting() {
            const sortSelect = document.getElementById('sortSelect');
            if (sortSelect) {
                sortSelect.addEventListener('change', function() {
                    const sortValue = this.value;
                    const url = new URL(window.location);
                    url.searchParams.set('sort', sortValue);
                    url.searchParams.delete('page'); // Reset to first page
                    window.location.href = url.toString();
                });
            }
        }
        
        // Initialize filter functionality
        function initFilters() {
            // Price range filter
            const priceRange = document.getElementById('priceRange');
            const maxPriceSpan = document.getElementById('maxPrice');
            
            if (priceRange && maxPriceSpan) {
                priceRange.addEventListener('input', function() {
                    maxPriceSpan.textContent = '$' + this.value;
                });
                
                priceRange.addEventListener('change', function() {
                    applyFilters();
                });
            }
            
            // Brand filter
            const brandCheckboxes = document.querySelectorAll('.brand-filter input[type="checkbox"]');
            brandCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    applyFilters();
                });
            });
        }
        
        // Apply filters
        function applyFilters() {
            const url = new URL(window.location);
            
            // Get price range
            const priceRange = document.getElementById('priceRange');
            if (priceRange) {
                const maxPrice = priceRange.value;
                if (maxPrice < 1000) {
                    url.searchParams.set('max_price', maxPrice);
                } else {
                    url.searchParams.delete('max_price');
                }
            }
            
            // Get selected brands
            const selectedBrands = Array.from(document.querySelectorAll('.brand-filter input[type="checkbox"]:checked'))
                .map(checkbox => checkbox.value);
            
            if (selectedBrands.length > 0) {
                url.searchParams.set('brands', selectedBrands.join(','));
            } else {
                url.searchParams.delete('brands');
            }
            
            // Reset to first page
            url.searchParams.delete('page');
            
            // Reload page with new filters
            window.location.href = url.toString();
        }
        
        // Initialize clear filters functionality
        function initClearFilters() {
            const clearFiltersBtn = document.getElementById('clearFilters');
            if (clearFiltersBtn) {
                clearFiltersBtn.addEventListener('click', function() {
                    // Get the base URL without any parameters
                    const url = new URL(window.location);
                    const baseUrl = url.origin + url.pathname;
                    window.location.href = baseUrl;
                });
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

