<?php
require_once __DIR__ . '/../config/database.php';

class Category {
    private $conn;
    
    public function __construct() {
        $this->conn = getDB();
    }
    
    public function getAllCategories() {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM categories ORDER BY parent_id, name");
            $stmt->execute();
            $categories = $stmt->fetchAll();
            
            // Organize categories into hierarchy
            $organized = [];
            foreach ($categories as $category) {
                if ($category['parent_id'] === null) {
                    $organized[$category['id']] = $category;
                    $organized[$category['id']]['subcategories'] = [];
                }
            }
            
            foreach ($categories as $category) {
                if ($category['parent_id'] !== null) {
                    $organized[$category['parent_id']]['subcategories'][] = $category;
                }
            }
            
            return array_values($organized);
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    public function getCategoryById($id) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function getMainCategories() {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }
    
    public function getSubcategories($parentId) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM categories WHERE parent_id = ? ORDER BY name");
            $stmt->execute([$parentId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }
    
    public function createCategory($data) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO categories (name, description, image, parent_id) 
                VALUES (?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $data['name'],
                $data['description'] ?? null,
                $data['image'] ?? null,
                $data['parent_id'] ?? null
            ]);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Category created successfully',
                    'id' => $this->conn->lastInsertId()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to create category'
                ];
            }
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    public function updateCategory($id, $data) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE categories SET 
                name = ?, description = ?, image = ?, parent_id = ?
                WHERE id = ?
            ");
            
            $result = $stmt->execute([
                $data['name'],
                $data['description'] ?? null,
                $data['image'] ?? null,
                $data['parent_id'] ?? null,
                $id
            ]);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Category updated successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to update category'
                ];
            }
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    public function deleteCategory($id) {
        try {
            // Check if category has subcategories
            $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM categories WHERE parent_id = ?");
            $stmt->execute([$id]);
            $subcategoryCount = $stmt->fetch()['count'];
            
            if ($subcategoryCount > 0) {
                return [
                    'success' => false,
                    'message' => 'Cannot delete category with subcategories'
                ];
            }
            
            // Check if category has products
            $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
            $stmt->execute([$id]);
            $productCount = $stmt->fetch()['count'];
            
            if ($productCount > 0) {
                return [
                    'success' => false,
                    'message' => 'Cannot delete category with products'
                ];
            }
            
            $stmt = $this->conn->prepare("DELETE FROM categories WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Category deleted successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to delete category'
                ];
            }
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    public function getCategoryStats() {
        try {
            $stats = [];
            
            // Total categories
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM categories");
            $stmt->execute();
            $stats['total_categories'] = $stmt->fetch()['total'];
            
            // Main categories
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM categories WHERE parent_id IS NULL");
            $stmt->execute();
            $stats['main_categories'] = $stmt->fetch()['total'];
            
            // Subcategories
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM categories WHERE parent_id IS NOT NULL");
            $stmt->execute();
            $stats['subcategories'] = $stmt->fetch()['total'];
            
            // Categories with products
            $stmt = $this->conn->prepare("
                SELECT COUNT(DISTINCT c.id) as total 
                FROM categories c 
                JOIN products p ON c.id = p.category_id 
                WHERE p.status = 'active'
            ");
            $stmt->execute();
            $stats['categories_with_products'] = $stmt->fetch()['total'];
            
            return $stats;
            
        } catch (PDOException $e) {
            return [];
        }
    }

    // Admin methods
    public function getAll() {
        try {
            $stmt = $this->conn->prepare("
                SELECT c.*, 
                       COUNT(p.id) as product_count 
                FROM categories c 
                LEFT JOIN products p ON c.id = p.category_id 
                GROUP BY c.id 
                ORDER BY c.name
            ");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function create($data) {
        try {
            $sql = "INSERT INTO categories (name, description, image, parent_id) 
                    VALUES (?, ?, ?, ?)";
            
            $stmt = $this->conn->prepare($sql);
            $result = $stmt->execute([
                $data['name'],
                $data['description'],
                $data['image'],
                $data['parent_id'] ?? null
            ]);
            
            return $result ? $this->conn->lastInsertId() : false;
            
        } catch (PDOException $e) {
            error_log("Category create error: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $data) {
        try {
            $sql = "UPDATE categories SET name = ?, description = ?, image = ?, parent_id = ? 
                    WHERE id = ?";
            
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                $data['name'],
                $data['description'],
                $data['image'],
                $data['parent_id'] ?? null,
                $id
            ]);
            
        } catch (PDOException $e) {
            error_log("Category update error: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id) {
        try {
            // Check if category has products
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $stmt->execute([$id]);
            $productCount = $stmt->fetchColumn();
            
            if ($productCount > 0) {
                return false; // Cannot delete category with products
            }
            
            // Check if category has subcategories
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM categories WHERE parent_id = ?");
            $stmt->execute([$id]);
            $subcategoryCount = $stmt->fetchColumn();
            
            if ($subcategoryCount > 0) {
                return false; // Cannot delete category with subcategories
            }
            
            // Delete category
            $stmt = $this->conn->prepare("DELETE FROM categories WHERE id = ?");
            return $stmt->execute([$id]);
            
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>
