<?php
require_once __DIR__ . '/../config/database.php';

class Product {
    private $conn;
    
    public function __construct() {
        $this->conn = getDB();
    }
    
    public function getAllProducts($limit = null, $offset = 0, $categoryId = null, $search = null, $featured = null, $sort = 'newest', $maxPrice = null, $brands = null) {
        try {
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
            
            if ($featured !== null) {
                $sql .= " AND p.featured = ?";
                $params[] = $featured ? 1 : 0;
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
            
            if ($limit) {
                $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll();
            
            
            return $results;
            
        } catch (PDOException $e) {
            // Log the error for debugging
            error_log("Product::getAllProducts error: " . $e->getMessage());
            error_log("Product::getAllProducts SQL: " . $sql);
            error_log("Product::getAllProducts params: " . json_encode($params));
            return [];
        }
    }
    
    public function getProductById($id) {
        try {
            $stmt = $this->conn->prepare("
                SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.id = ? AND p.status = 'active'
            ");
            $stmt->execute([$id]);
            $product = $stmt->fetch();
            
            if ($product) {
                // Get product images
                $stmt = $this->conn->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, is_primary DESC");
                $stmt->execute([$id]);
                $product['images'] = $stmt->fetchAll();
                
                // Get related products
                $stmt = $this->conn->prepare("
                    SELECT p.*, pi.image_url as primary_image 
                    FROM products p 
                    LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1 
                    WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' 
                    LIMIT 4
                ");
                $stmt->execute([$product['category_id'], $id]);
                $product['related_products'] = $stmt->fetchAll();
            }
            
            return $product;
            
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function getFeaturedProducts($limit = 8) {
        return $this->getAllProducts($limit, 0, null, null, true);
    }
    
    public function getProductsByCategory($categoryId, $limit = null, $offset = 0) {
        return $this->getAllProducts($limit, $offset, $categoryId);
    }
    
    public function searchProducts($searchTerm, $limit = null, $offset = 0) {
        return $this->getAllProducts($limit, $offset, null, $searchTerm);
    }
    
    public function getProductCount($categoryId = null, $search = null, $maxPrice = null, $brands = null) {
        try {
            $sql = "SELECT COUNT(*) as count FROM products WHERE status = 'active'";
            $params = [];
            
            if ($categoryId) {
                // Check if this is a main category (1-5) and include subcategories
                if ($categoryId >= 1 && $categoryId <= 5) {
                    $sql .= " AND (category_id = ? OR category_id IN (SELECT id FROM categories WHERE parent_id = ?))";
                    $params[] = $categoryId;
                    $params[] = $categoryId;
                } else {
                    $sql .= " AND category_id = ?";
                    $params[] = $categoryId;
                }
            }
            
            if ($search) {
                $sql .= " AND (name LIKE ? OR description LIKE ? OR brand LIKE ?)";
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            if ($maxPrice !== null) {
                $sql .= " AND price <= ?";
                $params[] = $maxPrice;
            }
            
            if ($brands !== null && is_array($brands) && !empty($brands)) {
                $placeholders = str_repeat('?,', count($brands) - 1) . '?';
                $sql .= " AND brand IN ($placeholders)";
                $params = array_merge($params, $brands);
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();
            return $result['count'];
            
        } catch (PDOException $e) {
            return 0;
        }
    }
    
    public function updateStock($productId, $quantity) {
        try {
            $stmt = $this->conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
            $result = $stmt->execute([$quantity, $productId]);
            
            if ($result) {
                // Check if stock is now 0
                $stmt = $this->conn->prepare("SELECT stock_quantity FROM products WHERE id = ?");
                $stmt->execute([$productId]);
                $product = $stmt->fetch();
                
                if ($product['stock_quantity'] <= 0) {
                    $stmt = $this->conn->prepare("UPDATE products SET status = 'out_of_stock' WHERE id = ?");
                    $stmt->execute([$productId]);
                }
            }
            
            return $result;
            
        } catch (PDOException $e) {
            return false;
        }
    }

    // Admin methods
    public function getAll($limit = 10, $offset = 0, $search = '', $categoryFilter = '') {
        try {
            // Build the query with filters
            $sql = "SELECT p.*, c.name as category_name, pi.image_url as primary_image 
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id 
                    LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1 
                    WHERE 1=1";
            
            $params = [];
            
            // Add search filter
            if (!empty($search)) {
                $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)";
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            // Add category filter
            if (!empty($categoryFilter)) {
                // Check if this is a parent category and include subcategories
                $subcategorySql = "SELECT id FROM categories WHERE parent_id = ?";
                $subcategoryStmt = $this->conn->prepare($subcategorySql);
                $subcategoryStmt->execute([$categoryFilter]);
                $subcategories = $subcategoryStmt->fetchAll(PDO::FETCH_COLUMN);
                
                if (!empty($subcategories)) {
                    // Parent category: include products from subcategories
                    $placeholders = str_repeat('?,', count($subcategories) - 1) . '?';
                    $sql .= " AND (p.category_id = ? OR p.category_id IN ($placeholders))";
                    $params[] = $categoryFilter; // Include the parent category itself
                    $params = array_merge($params, $subcategories); // Include all subcategories
                } else {
                    // Regular category: exact match
                    $sql .= " AND p.category_id = ?";
                    $params[] = $categoryFilter;
                }
            }
            
            $sql .= " ORDER BY p.id DESC";
            
            if ($limit) {
                $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Ensure category_name is set (fallback for products without categories)
            foreach ($results as &$product) {
                if (empty($product['category_name'])) {
                    $product['category_name'] = 'Uncategorized';
                }
            }
            
            return $results;
            
        } catch (PDOException $e) {
            error_log("Product getAll error: " . $e->getMessage());
            return [];
        }
    }

    public function getTotalCount($search = '', $categoryFilter = '') {
        try {
            $sql = "SELECT COUNT(*) FROM products p WHERE 1=1";
            $params = [];
            
            // Add search filter
            if (!empty($search)) {
                $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)";
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            // Add category filter
            if (!empty($categoryFilter)) {
                // Check if this is a parent category and include subcategories
                $subcategorySql = "SELECT id FROM categories WHERE parent_id = ?";
                $subcategoryStmt = $this->conn->prepare($subcategorySql);
                $subcategoryStmt->execute([$categoryFilter]);
                $subcategories = $subcategoryStmt->fetchAll(PDO::FETCH_COLUMN);
                
                if (!empty($subcategories)) {
                    // Parent category: include products from subcategories
                    $placeholders = str_repeat('?,', count($subcategories) - 1) . '?';
                    $sql .= " AND (p.category_id = ? OR p.category_id IN ($placeholders))";
                    $params[] = $categoryFilter; // Include the parent category itself
                    $params = array_merge($params, $subcategories); // Include all subcategories
                } else {
                    // Regular category: exact match
                    $sql .= " AND p.category_id = ?";
                    $params[] = $categoryFilter;
                }
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
            
        } catch (PDOException $e) {
            error_log("Product getTotalCount error: " . $e->getMessage());
            return 0;
        }
    }

    public function create($data) {
        try {
            $sql = "INSERT INTO products (name, description, price, discount_price, stock_quantity, category_id, status, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            
            $stmt = $this->conn->prepare($sql);
            $result = $stmt->execute([
                $data['name'],
                $data['description'],
                $data['price'],
                $data['discount_price'],
                $data['stock_quantity'],
                $data['category_id'],
                $data['status']
            ]);
            
            if ($result) {
                $productId = $this->conn->lastInsertId();
                
                // Handle primary image
                if (!empty($data['primary_image'])) {
                    $this->addPrimaryImage($productId, $data['primary_image']);
                }
                
                // Handle additional images
                if (!empty($data['images'])) {
                    $this->addImages($productId, $data['images']);
                }
                
                return $productId;
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Product create error: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $data) {
        try {
            $sql = "UPDATE products SET name = ?, description = ?, price = ?, discount_price = ?, 
                    stock_quantity = ?, category_id = ?, status = ?, updated_at = NOW() 
                    WHERE id = ?";
            
            $stmt = $this->conn->prepare($sql);
            $result = $stmt->execute([
                $data['name'],
                $data['description'],
                $data['price'],
                $data['discount_price'],
                $data['stock_quantity'],
                $data['category_id'],
                $data['status'],
                $id
            ]);
            
            if ($result) {
                // Handle primary image
                if (!empty($data['primary_image'])) {
                    $this->updatePrimaryImage($id, $data['primary_image']);
                }
                
                // Update additional images
                $this->updateImages($id, $data['images'] ?? []);
                return true;
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Product update error: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id) {
        try {
            // Delete product images first
            $stmt = $this->conn->prepare("DELETE FROM product_images WHERE product_id = ?");
            $stmt->execute([$id]);
            
            // Delete product
            $stmt = $this->conn->prepare("DELETE FROM products WHERE id = ?");
            return $stmt->execute([$id]);
            
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateStatus($id, $status) {
        try {
            $stmt = $this->conn->prepare("UPDATE products SET status = ?, updated_at = NOW() WHERE id = ?");
            return $stmt->execute([$status, $id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    private function addImages($productId, $images) {
        try {
            $sql = "INSERT INTO product_images (product_id, image_url, is_primary) VALUES (?, ?, 0)";
            $stmt = $this->conn->prepare($sql);
            
            foreach ($images as $image) {
                if (!empty($image)) {
                    $stmt->execute([$productId, $image]);
                }
            }
        } catch (PDOException $e) {
            // Silent fail for images
        }
    }

    private function updateImages($productId, $images) {
        try {
            // Delete existing images
            $stmt = $this->conn->prepare("DELETE FROM product_images WHERE product_id = ? AND is_primary = 0");
            $stmt->execute([$productId]);
            
            // Add new images
            $this->addImages($productId, $images);
        } catch (PDOException $e) {
            // Silent fail for images
        }
    }

    private function addPrimaryImage($productId, $imageUrl) {
        try {
            $sql = "INSERT INTO product_images (product_id, image_url, is_primary, sort_order) VALUES (?, ?, 1, 0)";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$productId, $imageUrl]);
        } catch (PDOException $e) {
            error_log("Add primary image error: " . $e->getMessage());
        }
    }

    private function updatePrimaryImage($productId, $imageUrl) {
        try {
            // First, remove primary status from existing primary image
            $stmt = $this->conn->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = ? AND is_primary = 1");
            $stmt->execute([$productId]);
            
            // Check if this image already exists
            $stmt = $this->conn->prepare("SELECT id FROM product_images WHERE product_id = ? AND image_url = ?");
            $stmt->execute([$productId, $imageUrl]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                // Update existing image to be primary
                $stmt = $this->conn->prepare("UPDATE product_images SET is_primary = 1 WHERE id = ?");
                $stmt->execute([$existing['id']]);
            } else {
                // Add new primary image
                $this->addPrimaryImage($productId, $imageUrl);
            }
        } catch (PDOException $e) {
            error_log("Update primary image error: " . $e->getMessage());
        }
    }
}
?>
