<?php
/**
 * Unified Logout Handler
 * 
 * This file handles logout for all users (admin and regular) consistently
 * across all pages. It destroys the session completely and redirects to the homepage.
 */

// Prevent any output before redirect
ob_start();

require_once 'config/database.php';
require_once 'classes/User.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Store user info before logout for logging
$userId = $_SESSION['user_id'] ?? 'Unknown';
$userRole = $_SESSION['user_role'] ?? 'Unknown';
$isAdmin = isAdmin();

// Log logout attempt
error_log("Logout attempt - User ID: $userId, Role: $userRole, Is Admin: " . ($isAdmin ? 'Yes' : 'No'));

// Perform logout using User class
$user = new User();
$result = $user->logout();

if ($result['success']) {
    // Log successful logout
    error_log("Logout successful - User ID: $userId, Role: $userRole");
    
    // Clear any output buffer
    ob_clean();
    
    // Use proper PHP redirect
    header("Location: https://php-d5b13.wasmer.app/?logout=success");
    exit();
} else {
    // Log logout failure
    error_log("Logout failed - User ID: $userId, Error: " . $result['message']);
    
    // Clear any output buffer
    ob_clean();
    
    // Use proper PHP redirect with error message
    header("Location: https://php-d5b13.wasmer.app/?error=" . urlencode($result['message']));
    exit();
}
?>
