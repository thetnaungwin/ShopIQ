<?php
require_once 'config/database.php';
require_once 'classes/Product.php';

header('Content-Type: application/json');

$category = new Category();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'all':
        $categories = $category->getAllCategories();
        echo json_encode($categories);
        break;
        
    case 'main':
        $categories = $category->getMainCategories();
        echo json_encode($categories);
        break;
        
    case 'subcategories':
        $parentId = $_GET['parent_id'] ?? null;
        if ($parentId) {
            $subcategories = $category->getSubcategories($parentId);
            echo json_encode($subcategories);
        } else {
            echo json_encode(['error' => 'Parent ID required']);
        }
        break;
        
    case 'single':
        $id = $_GET['id'] ?? null;
        if ($id) {
            $categoryData = $category->getCategoryById($id);
            echo json_encode($categoryData);
        } else {
            echo json_encode(['error' => 'Category ID required']);
        }
        break;
        
    default:
        // Return main categories by default
        $categories = $category->getMainCategories();
        echo json_encode($categories);
        break;
}
?>
