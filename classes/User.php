<?php
require_once __DIR__ . '/../config/database.php';

class User {
    private $conn;
    
    public function __construct() {
        $this->conn = getDB();
    }
    
    public function register($data) {
        try {
            // Check if email already exists
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$data['email']]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
            
            // Check if username already exists
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$data['username']]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Username already exists'];
            }
            
            // Hash password
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $this->conn->prepare("
                INSERT INTO users (username, email, password, first_name, last_name, phone, address, city, state, zip_code, country) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $data['username'],
                $data['email'],
                $hashedPassword,
                $data['first_name'],
                $data['last_name'],
                $data['phone'] ?? null,
                $data['address'] ?? null,
                $data['city'] ?? null,
                $data['state'] ?? null,
                $data['zip_code'] ?? null,
                $data['country'] ?? null
            ]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Registration successful'];
            } else {
                return ['success' => false, 'message' => 'Registration failed'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function login($email, $password) {
        try {
            $stmt = $this->conn->prepare("SELECT id, username, email, password, first_name, last_name, role FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['user_role'] = $user['role'];
                
                return ['success' => true, 'message' => 'Login successful', 'user' => $user];
            } else {
                return ['success' => false, 'message' => 'Invalid email or password'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function logout() {
        try {
            // Store user info for logging before clearing
            $userId = $_SESSION['user_id'] ?? 'Unknown';
            $userRole = $_SESSION['user_role'] ?? 'Unknown';
            
            // Clear all session variables first
            $_SESSION = array();
            
            // Destroy the session cookie with proper parameters
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 3600,
                    $params["path"], 
                    $params["domain"], 
                    $params["secure"], 
                    $params["httponly"]
                );
            }
            
            // Regenerate session ID to prevent session fixation
            if (session_status() == PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            
            // Destroy the session completely
            if (session_status() == PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            
            // Clear session array again after destruction
            $_SESSION = array();
            
            // Force session to be inactive and write close
            if (function_exists('session_write_close')) {
                session_write_close();
            }
            
            // Additional cleanup - clear any remaining session data
            if (session_status() == PHP_SESSION_ACTIVE) {
                session_unset();
                session_destroy();
            }
            
            // Log successful logout
            error_log("User logout successful - User ID: $userId, Role: $userRole");
            
            return ['success' => true, 'message' => 'Logged out successfully'];
            
        } catch (Exception $e) {
            error_log("Logout error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Logout failed: ' . $e->getMessage()];
        }
    }
    
    public function getUserById($id) {
        try {
            $stmt = $this->conn->prepare("SELECT id, username, email, first_name, last_name, phone, address, city, state, zip_code, country, role, created_at FROM users WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function updateProfile($id, $data) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE users SET 
                first_name = ?, last_name = ?, phone = ?, address = ?, city = ?, state = ?, zip_code = ?, country = ?
                WHERE id = ?
            ");
            
            $result = $stmt->execute([
                $data['first_name'],
                $data['last_name'],
                $data['phone'] ?? null,
                $data['address'] ?? null,
                $data['city'] ?? null,
                $data['state'] ?? null,
                $data['zip_code'] ?? null,
                $data['country'] ?? null,
                $id
            ]);
            
            if ($result) {
                // Update session data
                $_SESSION['first_name'] = $data['first_name'];
                $_SESSION['last_name'] = $data['last_name'];
                return ['success' => true, 'message' => 'Profile updated successfully'];
            } else {
                return ['success' => false, 'message' => 'Profile update failed'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function changePassword($id, $currentPassword, $newPassword) {
        try {
            // Verify current password
            $stmt = $this->conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            
            if (!$user || !password_verify($currentPassword, $user['password'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }
            
            // Update password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $result = $stmt->execute([$hashedPassword, $id]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Password changed successfully'];
            } else {
                return ['success' => false, 'message' => 'Password change failed'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    public function loginWithGoogle($googleId, $email, $firstName, $lastName, $avatarUrl) {
        try {
            // Try find by google_id
            $stmt = $this->conn->prepare("SELECT id, username, email, first_name, last_name, role FROM users WHERE google_id = ?");
            $stmt->execute([$googleId]);
            $user = $stmt->fetch();

            $userId = null;

            if (!$user) {
                // Try link by email if user already exists
                $stmt = $this->conn->prepare("SELECT id, username FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $existing = $stmt->fetch();

                if ($existing) {
                    $userId = (int)$existing['id'];
                    $stmt = $this->conn->prepare("UPDATE users SET google_id = ?, auth_provider = 'google', first_name = COALESCE(first_name, ?), last_name = COALESCE(last_name, ?), avatar = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$googleId, $firstName, $lastName, $avatarUrl, $userId]);
                } else {
                    // Create a unique username from email prefix
                    $base = explode('@', $email)[0];
                    $candidate = $base;
                    $suffix = 0;
                    while (true) {
                        $check = $this->conn->prepare("SELECT 1 FROM users WHERE username = ?");
                        $check->execute([$candidate]);
                        if (!$check->fetch()) break;
                        $suffix++;
                        $candidate = $base . $suffix;
                    }

                    $stmt = $this->conn->prepare("INSERT INTO users (username, email, google_id, auth_provider, password, first_name, last_name, avatar) VALUES (?, ?, ?, 'google', NULL, ?, ?, ?)");
                    $stmt->execute([$candidate, $email, $googleId, $firstName, $lastName, $avatarUrl]);
                    $userId = (int)$this->conn->lastInsertId();
                }

                $stmt = $this->conn->prepare("SELECT id, username, email, first_name, last_name, role FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
            }

            // Establish session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['user_role'] = $user['role'];

            return ['success' => true, 'message' => 'Login successful', 'user' => $user];

        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    // Admin methods
    public function getAll($limit = 10, $offset = 0, $search = '', $statusFilter = '') {
        try {
            $sql = "SELECT * FROM users WHERE 1=1";
            $params = [];
            
            if ($search) {
                $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR username LIKE ?)";
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            if ($statusFilter) {
                $sql .= " AND status = ?";
                $params[] = $statusFilter;
            }
            
            $sql .= " ORDER BY created_at DESC";
            
            if ($limit) {
                $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("User getAll error: " . $e->getMessage());
            return [];
        }
    }

    public function getTotalCount($search = '', $statusFilter = '') {
        try {
            $sql = "SELECT COUNT(*) FROM users WHERE 1=1";
            $params = [];
            
            if ($search) {
                $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR username LIKE ?)";
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            if ($statusFilter) {
                $sql .= " AND status = ?";
                $params[] = $statusFilter;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
            
        } catch (PDOException $e) {
            error_log("User getTotalCount error: " . $e->getMessage());
            return 0;
        }
    }

    public function getTotalCountByRole($role = '') {
        try {
            $sql = "SELECT COUNT(*) FROM users WHERE 1=1";
            $params = [];
            
            if ($role) {
                $sql .= " AND role = ?";
                $params[] = $role;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
            
        } catch (PDOException $e) {
            error_log("User getTotalCountByRole error: " . $e->getMessage());
            return 0;
        }
    }

    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM users WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateStatus($id, $status) {
        try {
            $stmt = $this->conn->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
            return $stmt->execute([$status, $id]);
        } catch (PDOException $e) {
            error_log("User updateStatus error: " . $e->getMessage());
            return false;
        }
    }

    public function getStats() {
        try {
            $stats = [];
            
            // Total users
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM users");
            $stmt->execute();
            $stats['total_users'] = $stmt->fetchColumn();
            
            // Active users
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM users WHERE status = 'active'");
            $stmt->execute();
            $stats['active_users'] = $stmt->fetchColumn();
            
            // Inactive users
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM users WHERE status = 'inactive'");
            $stmt->execute();
            $stats['inactive_users'] = $stmt->fetchColumn();
            
            // Admin users
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
            $stmt->execute();
            $stats['admin_users'] = $stmt->fetchColumn();
            
            return $stats;
            
        } catch (PDOException $e) {
            error_log("User getStats error: " . $e->getMessage());
            return [];
        }
    }
}
?>
