<?php
require_once 'config/database.php';
require_once 'classes/Product.php';

header('Content-Type: application/json');

$product = new Product();
$category = new Category();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'featured':
        $limit = $_GET['limit'] ?? 8;
        $products = $product->getFeaturedProducts($limit);
        echo json_encode($products);
        break;
        
    case 'all':
        $limit = $_GET['limit'] ?? null;
        $offset = $_GET['offset'] ?? 0;
        $categoryId = $_GET['category_id'] ?? null;
        $search = $_GET['search'] ?? null;
        $featured = $_GET['featured'] ?? null;
        
        if ($featured !== null) {
            $featured = $featured === '1' || $featured === 'true';
        }
        
        $products = $product->getAllProducts($limit, $offset, $categoryId, $search, $featured);
        echo json_encode($products);
        break;
        
    case 'single':
        $id = $_GET['id'] ?? null;
        if ($id) {
            $productData = $product->getProductById($id);
            echo json_encode($productData);
        } else {
            echo json_encode(['error' => 'Product ID required']);
        }
        break;
        
    case 'search':
        $searchTerm = $_GET['q'] ?? '';
        $limit = $_GET['limit'] ?? null;
        $offset = $_GET['offset'] ?? 0;
        
        if ($searchTerm) {
            $products = $product->searchProducts($searchTerm, $limit, $offset);
            echo json_encode($products);
        } else {
            echo json_encode([]);
        }
        break;
        
    case 'count':
        $categoryId = $_GET['category_id'] ?? null;
        $search = $_GET['search'] ?? null;
        $count = $product->getProductCount($categoryId, $search);
        echo json_encode(['count' => $count]);
        break;
        
        
    default:
        // Return all products by default
        $limit = $_GET['limit'] ?? 12;
        $offset = $_GET['offset'] ?? 0;
        $products = $product->getAllProducts($limit, $offset);
        echo json_encode($products);
        break;
}
?>
