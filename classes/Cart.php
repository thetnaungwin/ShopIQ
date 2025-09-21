<?php
require_once __DIR__ . '/../config/database.php';

class Cart {
    private $conn;
    
    public function __construct() {
        $this->conn = getDB();
    }
    
    public function addToCart($productId, $quantity = 1, $userId = null, $sessionId = null) {
        try {
            // Require user to be logged in
            if (!$userId) {
                return ['success' => false, 'message' => 'Please login to add items to cart', 'require_login' => true];
            }
            
            // Check if product exists and is available
            $stmt = $this->conn->prepare("SELECT id, stock_quantity FROM products WHERE id = ? AND status = 'active'");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            
            if (!$product) {
                return ['success' => false, 'message' => 'Product not found or unavailable'];
            }
            
            if ($product['stock_quantity'] < $quantity) {
                return ['success' => false, 'message' => 'Insufficient stock'];
            }
            
            // Check if item already exists in cart
            $sql = "SELECT id, quantity FROM cart WHERE product_id = ? AND user_id = ?";
            $params = [$productId, $userId];
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $existingItem = $stmt->fetch();
            
            if ($existingItem) {
                // Update quantity
                $newQuantity = $existingItem['quantity'] + $quantity;
                if ($newQuantity > $product['stock_quantity']) {
                    return ['success' => false, 'message' => 'Cannot add more items. Stock limit reached.'];
                }
                
                $stmt = $this->conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                $result = $stmt->execute([$newQuantity, $existingItem['id']]);
            } else {
                // Add new item
                $stmt = $this->conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $result = $stmt->execute([$userId, $productId, $quantity]);
            }
            
            if ($result) {
                return ['success' => true, 'message' => 'Item added to cart'];
            } else {
                return ['success' => false, 'message' => 'Failed to add item to cart'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function getCartItems($userId) {
        try {
            $sql = "SELECT c.*, p.name, p.price, p.discount_price, p.stock_quantity, p.sku, pi.image_url as image 
                    FROM cart c 
                    JOIN products p ON c.product_id = p.id 
                    LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1 
                    WHERE p.status = 'active' AND c.user_id = ?
                    ORDER BY c.created_at DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    public function updateCartItem($cartId, $quantity, $userId) {
        try {
            // Verify cart item belongs to user
            $sql = "SELECT c.*, p.stock_quantity FROM cart c JOIN products p ON c.product_id = p.id WHERE c.id = ? AND c.user_id = ?";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$cartId, $userId]);
            $cartItem = $stmt->fetch();
            
            if (!$cartItem) {
                return ['success' => false, 'message' => 'Cart item not found'];
            }
            
            if ($quantity <= 0) {
                return $this->removeFromCart($cartId, $userId);
            }
            
            if ($quantity > $cartItem['stock_quantity']) {
                return ['success' => false, 'message' => 'Insufficient stock'];
            }
            
            $stmt = $this->conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $result = $stmt->execute([$quantity, $cartId]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Cart updated'];
            } else {
                return ['success' => false, 'message' => 'Failed to update cart'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function removeFromCart($cartId, $userId) {
        try {
            $sql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
            
            $stmt = $this->conn->prepare($sql);
            $result = $stmt->execute([$cartId, $userId]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Item removed from cart'];
            } else {
                return ['success' => false, 'message' => 'Failed to remove item'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function clearCart($userId) {
        try {
            $sql = "DELETE FROM cart WHERE user_id = ?";
            
            $stmt = $this->conn->prepare($sql);
            $result = $stmt->execute([$userId]);
            
            return $result;
            
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function getCartTotal($userId) {
        $items = $this->getCartItems($userId);
        $total = 0;
        $itemCount = 0;
        
        foreach ($items as $item) {
            $price = $item['discount_price'] ? $item['discount_price'] : $item['price'];
            $total += $price * $item['quantity'];
            $itemCount += $item['quantity'];
        }
        
        return [
            'total' => $total,
            'item_count' => $itemCount,
            'items' => $items
        ];
    }
    
    public function mergeSessionCart($sessionId, $userId) {
        try {
            // Get session cart items (temporary method for session-based items)
            $sql = "SELECT c.*, p.name, p.price, p.discount_price, p.stock_quantity, p.sku, pi.image_url as image 
                    FROM cart c 
                    JOIN products p ON c.product_id = p.id 
                    LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1 
                    WHERE p.status = 'active' AND c.session_id = ? AND c.user_id IS NULL
                    ORDER BY c.created_at DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$sessionId]);
            $sessionItems = $stmt->fetchAll();
            
            foreach ($sessionItems as $item) {
                // Add to user cart
                $this->addToCart($item['product_id'], $item['quantity'], $userId);
            }
            
            // Clear session cart
            $stmt = $this->conn->prepare("DELETE FROM cart WHERE session_id = ? AND user_id IS NULL");
            $stmt->execute([$sessionId]);
            
            return true;
            
        } catch (PDOException $e) {
            return false;
        }
    }
}

class Wishlist {
    private $conn;
    
    public function __construct() {
        $this->conn = getDB();
    }
    
    public function addToWishlist($userId, $productId) {
        try {
            // Check if already in wishlist
            $stmt = $this->conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$userId, $productId]);
            
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Item already in wishlist'];
            }
            
            $stmt = $this->conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
            $result = $stmt->execute([$userId, $productId]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Added to wishlist'];
            } else {
                return ['success' => false, 'message' => 'Failed to add to wishlist'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function removeFromWishlist($userId, $productId) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
            $result = $stmt->execute([$userId, $productId]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Removed from wishlist'];
            } else {
                return ['success' => false, 'message' => 'Failed to remove from wishlist'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function getWishlistItems($userId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT w.*, p.name, p.price, p.discount_price, p.sku, pi.image_url as image 
                FROM wishlist w 
                JOIN products p ON w.product_id = p.id 
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1 
                WHERE p.status = 'active' AND w.user_id = ?
                ORDER BY w.created_at DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    public function isInWishlist($userId, $productId) {
        try {
            $stmt = $this->conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$userId, $productId]);
            return $stmt->fetch() ? true : false;
            
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>
