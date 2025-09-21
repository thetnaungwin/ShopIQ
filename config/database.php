<?php
// Database configuration
class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            // Log the error to a file for debugging
            error_log("Connection error: " . $exception->getMessage(), 3, '/path/to/error.log');
            // You can display a generic message to the user for security purposes
            echo "Connection to the database failed. Please try again later.";
            exit; // Stop further execution
        }

        return $this->conn;
    }
}

// Global database connection function
function getDB() {
    static $database = null;
    if ($database === null) {
        $database = new Database();
    }
    return $database->getConnection();
}

// Session configuration
if (session_status() == PHP_SESSION_NONE) {
    // Configure secure session settings
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Strict');
    
    // Set session name
    session_name('LUXELANE_SESSION');
    
    // Start the session
    session_start();
    
    // Regenerate session ID periodically for security
    if (!isset($_SESSION['last_regeneration'])) {
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
}

// Utility functions
function sanitize($data) {
    // Trim and remove control characters; escape HTML to avoid XSS.
    $data = trim((string)$data);
    // Normalize line endings and strip non-printable characters
    $data = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $data);
    return htmlspecialchars($data, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function generateOrderNumber() {
    return 'ORD' . date('YmdHis') . rand(1000, 9999);
}

function formatPrice($price) {
    return '$' . number_format($price, 2);
}

function calculateDiscount($originalPrice, $discountPrice) {
    if ($discountPrice && $discountPrice < $originalPrice) {
        return round((($originalPrice - $discountPrice) / $originalPrice) * 100);
    }
    return 0;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function redirect($url, $permanent = false) {
    if (strpos($url, 'http') === 0) {
        header("Location: $url", true, $permanent ? 301 : 302);
    } else {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $scriptName = $_SERVER['SCRIPT_NAME'];
        $basePath = dirname($scriptName);

        if (strpos($basePath, '/admin') !== false) {
            $basePath = dirname($basePath);
        }
        
        $basePath = rtrim($basePath, '/');
        
        if (strpos($url, '/') === 0) {
            $fullUrl = $protocol . '://' . $host . $url;
        } else {
            $fullUrl = $protocol . '://' . $host . $basePath . '/' . ltrim($url, '/');
        }

        // Ensure no double slashes
        $fullUrl = str_replace('//', '/', $fullUrl);
        $fullUrl = str_replace(':/', '://', $fullUrl);

        header("Location: $fullUrl", true, $permanent ? 301 : 302);
    }
    exit();
}
?>
