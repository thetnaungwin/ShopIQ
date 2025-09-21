<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Product.php';

class Order {
    private $conn;
    
    public function __construct() {
        $this->conn = getDB();
    }
    
    public function createOrder($userId, $orderData) {
        try {
            $this->conn->beginTransaction();
            
            // Generate order number
            $orderNumber = generateOrderNumber();
            
            // Create order
            $stmt = $this->conn->prepare("
                INSERT INTO orders (user_id, order_number, total_amount, shipping_address, billing_address, payment_method, shipping_cost, tax_amount, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $userId,
                $orderNumber,
                $orderData['total_amount'],
                $orderData['shipping_address'],
                $orderData['billing_address'],
                $orderData['payment_method'],
                $orderData['shipping_cost'] ?? 0,
                $orderData['tax_amount'] ?? 0,
                $orderData['notes'] ?? null
            ]);
            
            if (!$result) {
                throw new Exception('Failed to create order');
            }
            
            $orderId = $this->conn->lastInsertId();
            
            // Add order items
            foreach ($orderData['items'] as $item) {
                $stmt = $this->conn->prepare("
                    INSERT INTO order_items (order_id, product_id, quantity, price) 
                    VALUES (?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['quantity'],
                    $item['price']
                ]);
                
                // Update product stock
                $product = new Product();
                $product->updateStock($item['product_id'], $item['quantity']);
            }
            
            $this->conn->commit();
            
            return [
                'success' => true,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'message' => 'Order created successfully'
            ];
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            return [
                'success' => false,
                'message' => 'Order creation failed: ' . $e->getMessage()
            ];
        }
    }
    
    public function getOrdersByUser($userId, $limit = null, $offset = 0) {
        try {
            $sql = "SELECT * FROM orders WHERE user_id = ? AND order_status != 'cancelled' ORDER BY created_at DESC";
            
            if ($limit) {
                $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$userId]);
            $orders = $stmt->fetchAll();
            
            // Get order items for each order
            foreach ($orders as &$order) {
                $stmt = $this->conn->prepare("
                    SELECT oi.*, p.name, p.sku, pi.image_url as image 
                    FROM order_items oi 
                    JOIN products p ON oi.product_id = p.id 
                    LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1 
                    WHERE oi.order_id = ?
                ");
                $stmt->execute([$order['id']]);
                $order['items'] = $stmt->fetchAll();
            }
            
            return $orders;
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Get orders by user ID (alias for getOrdersByUser for consistency)
     * 
     * @param int $userId The user ID
     * @param int|null $limit Optional limit for number of orders
     * @param int $offset Optional offset for pagination
     * @return array Array of orders
     */
    public function getOrdersByUserId($userId, $limit = null, $offset = 0) {
        return $this->getOrdersByUser($userId, $limit, $offset);
    }
    
    public function getOrderById($orderId, $userId = null) {
        try {
            $sql = "SELECT * FROM orders WHERE id = ?";
            $params = [$orderId];
            
            if ($userId) {
                $sql .= " AND user_id = ?";
                $params[] = $userId;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $order = $stmt->fetch();
            
            if ($order) {
                // Get order items
                $stmt = $this->conn->prepare("
                    SELECT oi.*, p.name, p.sku, pi.image_url as image 
                    FROM order_items oi 
                    JOIN products p ON oi.product_id = p.id 
                    LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1 
                    WHERE oi.order_id = ?
                ");
                $stmt->execute([$orderId]);
                $order['items'] = $stmt->fetchAll();
            }
            
            return $order;
            
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function updateOrderStatus($orderId, $status, $userId = null) {
        try {
            $sql = "UPDATE orders SET order_status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $params = [$status, $orderId];
            
            if ($userId) {
                $sql .= " AND user_id = ?";
                $params[] = $userId;
            }
            
            $stmt = $this->conn->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                return ['success' => true, 'message' => 'Order status updated'];
            } else {
                return ['success' => false, 'message' => 'Failed to update order status'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function updatePaymentStatus($orderId, $status, $userId = null) {
        try {
            $sql = "UPDATE orders SET payment_status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $params = [$status, $orderId];
            
            if ($userId) {
                $sql .= " AND user_id = ?";
                $params[] = $userId;
            }
            
            $stmt = $this->conn->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                return ['success' => true, 'message' => 'Payment status updated'];
            } else {
                return ['success' => false, 'message' => 'Failed to update payment status'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function getAllOrders($limit = null, $offset = 0, $status = null) {
        try {
            $sql = "SELECT o.*, u.first_name, u.last_name, u.email 
                    FROM orders o 
                    JOIN users u ON o.user_id = u.id";
            
            $params = [];
            
            if ($status) {
                $sql .= " WHERE o.order_status = ?";
                $params[] = $status;
            }
            
            $sql .= " ORDER BY o.created_at DESC";
            
            if ($limit) {
                $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    public function getOrderStats() {
        try {
            $stats = [];
            
            // Total orders
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM orders");
            $stmt->execute();
            $stats['total_orders'] = $stmt->fetch()['total'];
            
            // Total revenue - include all completed orders (paid, delivered, shipped)
            $stmt = $this->conn->prepare("
                SELECT SUM(total_amount) as total 
                FROM orders 
                WHERE payment_status IN ('paid', 'completed') 
                OR order_status IN ('delivered', 'shipped', 'processing')
            ");
            $stmt->execute();
            $revenue = $stmt->fetch()['total'];
            $stats['total_revenue'] = $revenue ? (float)$revenue : 0;
            
            // Alternative: Total revenue from all orders (uncomment if you want to include all orders)
            // $stmt = $this->conn->prepare("SELECT SUM(total_amount) as total FROM orders");
            // $stmt->execute();
            // $allRevenue = $stmt->fetch()['total'];
            // $stats['total_revenue'] = $allRevenue ? (float)$allRevenue : 0;
            
            // Orders by status
            $stmt = $this->conn->prepare("SELECT order_status, COUNT(*) as count FROM orders GROUP BY order_status");
            $stmt->execute();
            $statusCounts = $stmt->fetchAll();
            
            $stats['orders_by_status'] = [];
            foreach ($statusCounts as $status) {
                $stats['orders_by_status'][$status['order_status']] = $status['count'];
            }
            
            // Specific counts for common statuses
            $stats['pending_orders'] = $stats['orders_by_status']['pending'] ?? 0;
            $stats['delivered_orders'] = $stats['orders_by_status']['delivered'] ?? 0;
            
            // Recent orders
            $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
            $stmt->execute();
            $stats['recent_orders'] = $stmt->fetch()['count'];
            
            return $stats;
            
        } catch (PDOException $e) {
            return [];
        }
    }

    // Admin methods
    public function getAll($limit = 10, $offset = 0, $statusFilter = '', $search = '') {
        try {
            $sql = "SELECT o.*, u.first_name, u.last_name, u.email 
                    FROM orders o 
                    LEFT JOIN users u ON o.user_id = u.id 
                    WHERE 1=1";
            
            $params = [];
            
            if ($statusFilter) {
                $sql .= " AND o.order_status = ?";
                $params[] = $statusFilter;
            }
            
            if ($search) {
                $sql .= " AND (o.order_number LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $sql .= " ORDER BY o.created_at DESC";
            
            if ($limit) {
                $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getTotalCount($statusFilter = '', $search = '') {
        try {
            $sql = "SELECT COUNT(*) FROM orders o 
                    LEFT JOIN users u ON o.user_id = u.id 
                    WHERE 1=1";
            $params = [];
            
            if ($statusFilter) {
                $sql .= " AND o.order_status = ?";
                $params[] = $statusFilter;
            }
            
            if ($search) {
                $sql .= " AND (o.order_number LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
            
        } catch (PDOException $e) {
            return 0;
        }
    }

    public function updateStatus($id, $status) {
        try {
            $stmt = $this->conn->prepare("UPDATE orders SET order_status = ?, updated_at = NOW() WHERE id = ?");
            return $stmt->execute([$status, $id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function delete($id) {
        try {
            $this->conn->beginTransaction();
            
            // Delete order items first
            $stmt = $this->conn->prepare("DELETE FROM order_items WHERE order_id = ?");
            $stmt->execute([$id]);
            
            // Delete order
            $stmt = $this->conn->prepare("DELETE FROM orders WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            $this->conn->commit();
            return $result;
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    public function getStats() {
        try {
            $stats = [];
            
            // Total orders
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM orders");
            $stmt->execute();
            $stats['total_orders'] = $stmt->fetchColumn();
            
            // Pending orders
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM orders WHERE order_status = 'pending'");
            $stmt->execute();
            $stats['pending_orders'] = $stmt->fetchColumn();
            
            // Processing orders
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM orders WHERE order_status = 'processing'");
            $stmt->execute();
            $stats['processing_orders'] = $stmt->fetchColumn();
            
            // Shipped orders
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM orders WHERE order_status = 'shipped'");
            $stmt->execute();
            $stats['shipped_orders'] = $stmt->fetchColumn();
            
            // Delivered orders
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM orders WHERE order_status = 'delivered'");
            $stmt->execute();
            $stats['delivered_orders'] = $stmt->fetchColumn();
            
            // Cancelled orders
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM orders WHERE order_status = 'cancelled'");
            $stmt->execute();
            $stats['cancelled_orders'] = $stmt->fetchColumn();
            
            // Total revenue
            $stmt = $this->conn->prepare("SELECT SUM(total_amount) FROM orders WHERE order_status IN ('delivered', 'shipped', 'processing')");
            $stmt->execute();
            $stats['total_revenue'] = $stmt->fetchColumn() ?: 0;
            
            // Today's orders
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()");
            $stmt->execute();
            $stats['today_orders'] = $stmt->fetchColumn();
            
            // This week's orders
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
            $stmt->execute();
            $stats['week_orders'] = $stmt->fetchColumn();
            
            // This month's orders
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
            $stmt->execute();
            $stats['month_orders'] = $stmt->fetchColumn();
            
            return $stats;
            
        } catch (PDOException $e) {
            return [];
        }
    }
}
?>
