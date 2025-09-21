<?php
// Buffer output to prevent stray whitespace/notices from corrupting JSON
ob_start();

// Never display errors in API responses
@ini_set('display_errors', 0);

require_once 'config/database.php';
require_once 'classes/User.php';
require_once 'config/google.php';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $user = new User();
    
    $data = [
        'username' => sanitize($_POST['username']),
        'email' => sanitize($_POST['email']),
        'password' => $_POST['password'],
        'first_name' => sanitize($_POST['first_name']),
        'last_name' => sanitize($_POST['last_name']),
        'phone' => sanitize($_POST['phone'] ?? ''),
        'address' => sanitize($_POST['address'] ?? ''),
        'city' => sanitize($_POST['city'] ?? ''),
        'state' => sanitize($_POST['state'] ?? ''),
        'zip_code' => sanitize($_POST['zip_code'] ?? ''),
        'country' => sanitize($_POST['country'] ?? '')
    ];
    
    // Validation
    $errors = [];
    if (empty($data['username'])) $errors[] = 'Username is required';
    if (empty($data['email'])) $errors[] = 'Email is required';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    if (empty($data['password'])) $errors[] = 'Password is required';
    if (strlen($data['password']) < 6) $errors[] = 'Password must be at least 6 characters';
    if (empty($data['first_name'])) $errors[] = 'First name is required';
    if (empty($data['last_name'])) $errors[] = 'Last name is required';
    
    if (empty($errors)) {
        $result = $user->register($data);
        // Ensure clean JSON
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode($result);
    } else {
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    }
    exit;
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $user = new User();
    
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Email and password are required']);
        exit;
    }
    
    $result = $user->login($email, $password);
    if (!headers_sent()) header('Content-Type: application/json');
    @ob_clean();
    echo json_encode($result);
    exit;
}

// Handle Google Sign-In (ID token verification)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'google_login') {
    $idToken = $_POST['id_token'] ?? '';
    if (!$idToken) {
        echo json_encode(['success' => false, 'message' => 'Missing id_token']);
        exit;
    }

    // Verify token with Google tokeninfo endpoint (simple server-side verification)
    $verifyUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken);
    $ctx = stream_context_create(['http' => ['timeout' => 5]]);
    $resp = @file_get_contents($verifyUrl, false, $ctx);
    if ($resp === false) {
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode(['success' => false, 'message' => 'Google token verification failed']);
        exit;
    }

    $payload = json_decode($resp, true);
    if (!is_array($payload)) {
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode(['success' => false, 'message' => 'Invalid Google response']);
        exit;
    }

    // Validate audience matches our client id
    if (!isset($payload['aud']) || $payload['aud'] !== GOOGLE_CLIENT_ID) {
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode(['success' => false, 'message' => 'Invalid Google token audience']);
        exit;
    }

    $googleId = $payload['sub'] ?? null;
    $email = $payload['email'] ?? null;
    $firstName = $payload['given_name'] ?? '';
    $lastName = $payload['family_name'] ?? '';
    $avatarUrl = $payload['picture'] ?? '';

    if (!$googleId || !$email) {
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode(['success' => false, 'message' => 'Incomplete Google profile']);
        exit;
    }

    $user = new User();
    $result = $user->loginWithGoogle($googleId, $email, $firstName, $lastName, $avatarUrl);
    if (!headers_sent()) header('Content-Type: application/json');
    @ob_clean();
    echo json_encode($result);
    exit;
}

// Handle logout
if (($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'logout') || 
    ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'logout')) {
    
    // Check if user is admin before logout (for proper redirect)
    $isAdmin = isAdmin();
    
    // Perform logout
    $user = new User();
    $result = $user->logout();
    
    // Check if this is an AJAX request
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        // AJAX request - return JSON
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode($result);
    } else {
        // Direct form submission - redirect based on user type
        if ($result['success']) {
            // Redirect based on user type
            if ($isAdmin) {
                // Admin logout - redirect to main page with admin logout message
                header("Location: https://php-d5b13.wasmer.app/?admin_logout=success");
            } else {
                // Regular user logout - redirect to main page with regular logout message
                header("Location: https://php-d5b13.wasmer.app/?logout=success");
            }
        } else {
            header("Location: https://php-d5b13.wasmer.app/?error=" . urlencode($result['message']));
        }
        exit();
    }
    exit;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    if (!isLoggedIn()) {
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode(['success' => false, 'message' => 'Please login first']);
        exit;
    }
    
    $user = new User();
    
    $data = [
        'first_name' => sanitize($_POST['first_name']),
        'last_name' => sanitize($_POST['last_name']),
        'phone' => sanitize($_POST['phone'] ?? ''),
        'address' => sanitize($_POST['address'] ?? ''),
        'city' => sanitize($_POST['city'] ?? ''),
        'state' => sanitize($_POST['state'] ?? ''),
        'zip_code' => sanitize($_POST['zip_code'] ?? ''),
        'country' => sanitize($_POST['country'] ?? '')
    ];
    
    $result = $user->updateProfile($_SESSION['user_id'], $data);
    if (!headers_sent()) header('Content-Type: application/json');
    @ob_clean();
    echo json_encode($result);
    exit;
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    if (!isLoggedIn()) {
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode(['success' => false, 'message' => 'Please login first']);
        exit;
    }
    
    $user = new User();
    
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode(['success' => false, 'message' => 'All password fields are required']);
        exit;
    }
    
    if ($newPassword !== $confirmPassword) {
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode(['success' => false, 'message' => 'New passwords do not match']);
        exit;
    }
    
    if (strlen($newPassword) < 6) {
        if (!headers_sent()) header('Content-Type: application/json');
        @ob_clean();
        echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters']);
        exit;
    }
    
    $result = $user->changePassword($_SESSION['user_id'], $currentPassword, $newPassword);
    if (!headers_sent()) header('Content-Type: application/json');
    @ob_clean();
    echo json_encode($result);
    exit;
}
?>
