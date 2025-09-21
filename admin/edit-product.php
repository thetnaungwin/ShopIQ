<?php
// Redirect to add-product.php with the ID parameter
if (isset($_GET['id'])) {
    header('Location: add-product.php?id=' . (int)$_GET['id']);
    exit;
} else {
    header('Location: products.php');
    exit;
}
?>
