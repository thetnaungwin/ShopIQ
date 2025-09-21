<?php
require_once '../config/database.php';
require_once '../classes/Category.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$category = new Category();

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            $name = sanitize($_POST['name']);
            $description = sanitize($_POST['description']);
            $image = sanitize($_POST['image']);
            $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
            
            // Debug: Log the data being processed
            error_log("Category creation attempt: " . json_encode([
                'name' => $name,
                'description' => $description,
                'image' => $image,
                'parent_id' => $parentId
            ]));
            
            if (empty($name)) {
                $message = 'Category name is required.';
                $messageType = 'error';
            } else {
                $data = [
                    'name' => $name,
                    'description' => $description,
                    'image' => $image,
                    'parent_id' => $parentId
                ];
                
                $result = $category->create($data);
                error_log("Category creation result: " . ($result ? 'SUCCESS' : 'FAILED'));
                
                if ($result) {
                    $message = 'Category created successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to create category. Please check the database connection and try again.';
                    $messageType = 'error';
                }
            }
            break;
            
        case 'update':
            $categoryId = (int)$_POST['category_id'];
            $name = sanitize($_POST['name']);
            $description = sanitize($_POST['description']);
            $image = sanitize($_POST['image']);
            $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
            
            if (empty($name)) {
                $message = 'Category name is required.';
                $messageType = 'error';
            } elseif ($parentId && $parentId == $categoryId) {
                $message = 'A category cannot be its own parent.';
                $messageType = 'error';
            } else {
                $data = [
                    'name' => $name,
                    'description' => $description,
                    'image' => $image,
                    'parent_id' => $parentId
                ];
                
                $result = $category->update($categoryId, $data);
                if ($result) {
                    $message = 'Category updated successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to update category.';
                    $messageType = 'error';
                }
            }
            break;
            
        case 'delete':
            $categoryId = (int)$_POST['category_id'];
            
            $result = $category->delete($categoryId);
            if ($result) {
                $message = 'Category deleted successfully.';
                $messageType = 'success';
            } else {
                $message = 'Failed to delete category. This category may have products or subcategories.';
                $messageType = 'error';
            }
            break;
    }
}

// Get categories
$categories = $category->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories Management - LuxeLane Admin</title>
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
                    <a href="products.php" class="nav-item">
                        <i class="fas fa-box"></i>
                        <span>Products</span>
                    </a>
                    <a href="categories.php" class="nav-item active">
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
                        <h1>Categories Management</h1>
                        <p>Organize your products into categories</p>
                    </div>
                    <div class="page-actions">
                        <button class="btn btn-primary" id="addCategoryBtn">
                            <i class="fas fa-plus"></i>
                            Add Category
                        </button>
                    </div>
                </div>

                <?php if (isset($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Categories Grid -->
                <div class="categories-grid">
                    <?php if (empty($categories)): ?>
                        <div class="empty-state">
                            <i class="fas fa-tags"></i>
                            <h3>No Categories</h3>
                            <p>Create your first category to organize your products</p>
                            <button class="btn btn-primary" id="addFirstCategoryBtn">
                                <i class="fas fa-plus"></i>
                                Add Category
                            </button>
                        </div>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <div class="category-card">
                                <div class="category-image">
                                    <?php if ($cat['image']): ?>
                                        <img src="<?php echo htmlspecialchars($cat['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($cat['name']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-tag"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="category-info">
                                    <h3>
                                        <?php if ($cat['parent_id']): ?>
                                            <span class="subcategory-indicator">↳</span>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </h3>
                                    <p><?php echo htmlspecialchars($cat['description'] ?: 'No description'); ?></p>
                                    <div class="category-stats">
                                        <span class="product-count">
                                            <i class="fas fa-box"></i>
                                            <?php echo $cat['product_count'] ?? 0; ?> products
                                        </span>
                                        <?php if ($cat['parent_id']): ?>
                                            <span class="category-type">
                                                <i class="fas fa-tag"></i>
                                                Subcategory
                                            </span>
                                        <?php else: ?>
                                            <span class="category-type">
                                                <i class="fas fa-folder"></i>
                                                Main Category
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="category-actions">
                                    <button class="btn btn-sm btn-outline edit-category" 
                                            data-id="<?php echo $cat['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($cat['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($cat['description']); ?>"
                                            data-image="<?php echo htmlspecialchars($cat['image']); ?>"
                                            data-parent-id="<?php echo $cat['parent_id']; ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST" style="display: inline;" 
                                          onsubmit="return confirm('Are you sure you want to delete this category?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Modal -->
    <div id="categoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add Category</h2>
                <button class="modal-close">&times;</button>
            </div>
            <form id="categoryForm" method="POST">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="category_id" id="categoryId">
                
                <div class="form-group">
                    <label for="categoryName">Category Name *</label>
                    <input type="text" id="categoryName" name="name" required class="form-input">
                </div>
                
                <div class="form-group">
                    <label for="categoryDescription">Description</label>
                    <textarea id="categoryDescription" name="description" rows="3" class="form-textarea"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="categoryParent">Parent Category</label>
                    <select id="categoryParent" name="parent_id" class="form-input">
                        <option value="">No Parent (Main Category)</option>
                        <?php 
                        $mainCategories = $category->getMainCategories();
                        foreach ($mainCategories as $mainCat): 
                        ?>
                            <option value="<?php echo $mainCat['id']; ?>"><?php echo htmlspecialchars($mainCat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-help">Select a parent category to make this a subcategory</small>
                </div>
                
                <div class="form-group">
                    <label for="categoryImage">Image URL</label>
                    <input type="url" id="categoryImage" name="image" class="form-input">
                    <small class="form-help">Enter the URL of the category image</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        <span id="submitText">Create Category</span>
                    </button>
                    <button type="button" class="btn btn-outline" id="cancelBtn">Cancel</button>
                </div>
            </form>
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

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .category-card {
            background: var(--white);
            border: 1px solid var(--border-light);
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            position: relative;
        }

        .category-card:hover {
            box-shadow: 0 8px 30px var(--shadow-light);
            transform: translateY(-2px);
        }

        .category-image {
            width: 60px;
            height: 60px;
            background: var(--bg-light);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            overflow: hidden;
        }

        .category-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .category-image i {
            font-size: 1.5rem;
            color: var(--text-medium);
        }

        .category-info h3 {
            font-size: 1.125rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .category-info p {
            color: var(--text-medium);
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }

        .category-stats {
            margin-bottom: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .product-count,
        .category-type {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-medium);
            font-size: 0.875rem;
        }

        .subcategory-indicator {
            color: var(--primary-orange);
            font-weight: bold;
            margin-right: 0.5rem;
        }

        .category-type {
            background: var(--bg-light);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
        }

        .category-actions {
            display: flex;
            gap: 0.5rem;
            position: absolute;
            top: 1rem;
            right: 1rem;
        }

        .btn-sm {
            padding: 0.5rem;
            font-size: 0.75rem;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
            border: none;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem;
            color: var(--text-medium);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--text-light);
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .empty-state p {
            margin-bottom: 2rem;
        }

        /* Modal Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 3000;
            opacity: 0;
            transition: all 0.3s ease;
        }

        .modal.active {
            display: flex;
            opacity: 1;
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
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .modal-close:hover {
            color: var(--text-dark);
            background: var(--bg-light);
        }

        .form-group {
            margin-bottom: 1.5rem;
            padding: 0 2rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-dark);
        }

        .form-input,
        .form-textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid var(--border-light);
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary-orange);
        }

        .form-textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-help {
            font-size: 0.75rem;
            color: var(--text-medium);
            margin-top: 0.25rem;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            padding: 1rem 2rem 2rem;
            border-top: 1px solid var(--border-light);
            margin-top: 1rem;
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

            .categories-grid {
                grid-template-columns: 1fr;
            }

            .category-actions {
                position: static;
                margin-top: 1rem;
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

        // Category modal functionality
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('categoryModal');
            const addBtn = document.getElementById('addCategoryBtn');
            const addFirstBtn = document.getElementById('addFirstCategoryBtn');
            const editBtns = document.querySelectorAll('.edit-category');
            const closeBtn = document.querySelector('.modal-close');
            const cancelBtn = document.getElementById('cancelBtn');
            const form = document.getElementById('categoryForm');
            const modalTitle = document.getElementById('modalTitle');
            const formAction = document.getElementById('formAction');
            const categoryId = document.getElementById('categoryId');
            const submitText = document.getElementById('submitText');

            // Debug: Check if elements exist
            console.log('Modal elements found:', {
                modal: !!modal,
                addBtn: !!addBtn,
                addFirstBtn: !!addFirstBtn,
                editBtns: editBtns.length,
                closeBtn: !!closeBtn,
                cancelBtn: !!cancelBtn
            });

            // Ensure modal is initially hidden
            if (modal) {
                modal.classList.remove('active');
                console.log('Modal initialized and hidden');
            }

            function openModal(isEdit = false, categoryData = {}) {
                console.log('Opening modal:', { isEdit, categoryData });
                
                if (isEdit) {
                    modalTitle.textContent = 'Edit Category';
                    formAction.value = 'update';
                    categoryId.value = categoryData.id;
                    document.getElementById('categoryName').value = categoryData.name || '';
                    document.getElementById('categoryDescription').value = categoryData.description || '';
                    document.getElementById('categoryImage').value = categoryData.image || '';
                    document.getElementById('categoryParent').value = categoryData.parent_id || '';
                    submitText.textContent = 'Update Category';
                } else {
                    modalTitle.textContent = 'Add Category';
                    formAction.value = 'create';
                    categoryId.value = '';
                    form.reset();
                    submitText.textContent = 'Create Category';
                }
                
                modal.classList.add('active');
                console.log('Modal should be visible now');
            }

            function closeModal() {
                console.log('Closing modal');
                modal.classList.remove('active');
            }

            // Add event listeners
            if (addBtn) {
                addBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    console.log('Add button clicked');
                    openModal();
                });
            }
            
            if (addFirstBtn) {
                addFirstBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    console.log('Add first button clicked');
                    openModal();
                });
            }
            
            editBtns.forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    console.log('Edit button clicked');
                    const data = {
                        id: btn.dataset.id,
                        name: btn.dataset.name,
                        description: btn.dataset.description,
                        image: btn.dataset.image,
                        parent_id: btn.dataset.parentId
                    };
                    openModal(true, data);
                });
            });

            if (closeBtn) {
                closeBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    console.log('Close button clicked');
                    closeModal();
                });
            }
            
            if (cancelBtn) {
                cancelBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    console.log('Cancel button clicked');
                    closeModal();
                });
            }

            // Close modal when clicking outside
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    console.log('Modal backdrop clicked');
                    closeModal();
                }
            });

            // Close modal with Escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal.classList.contains('active')) {
                    console.log('Escape key pressed');
                    closeModal();
                }
            });

            // Make functions globally available for testing
            window.testOpenModal = () => openModal();
            window.testCloseModal = () => closeModal();
            window.testEditModal = () => openModal(true, {
                id: 1,
                name: 'Test Category',
                description: 'Test Description',
                image: '',
                parent_id: null
            });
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
