<?php
/**
 * Authentication Class
 * Handles user authentication, sessions, and role-based access control
 */

// Prevent class redeclaration
if (!class_exists('Auth')) {

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Login user
     */
    public function login($username, $password, $remember = false) {
        try {
            // Check for too many failed attempts
            if ($this->isAccountLocked($username)) {
                return [
                    'success' => false,
                    'message' => 'Account temporarily locked due to too many failed attempts. Try again later.'
                ];
            }
            
            // Find user by username or email
            $user = $this->db->fetchRow(
                "SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'",
                [$username, $username]
            );
            
            if (!$user) {
                $this->recordFailedAttempt($username);
                return [
                    'success' => false,
                    'message' => 'Invalid username or password'
                ];
            }
            
            // Verify password
            if (!verifyPassword($password, $user['password'])) {
                $this->recordFailedAttempt($username);
                return [
                    'success' => false,
                    'message' => 'Invalid username or password'
                ];
            }
            
            // Clear failed attempts
            $this->clearFailedAttempts($username);
            
            // Create session
            $this->createSession($user);
            
            // Update last login
            $this->db->update('users', 
                ['last_login' => date('Y-m-d H:i:s')], 
                'id = ?', 
                [$user['id']]
            );
            
            // Handle remember me
            if ($remember) {
                $this->setRememberToken($user['id']);
            }
            
            // Log activity
            logActivity($user['id'], 'login', 'User logged in');
            
            return [
                'success' => true,
                'message' => 'Login successful',
                'user' => $this->getUserData($user)
            ];
            
        } catch (Exception $e) {
            error_log('Login error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred during login'
            ];
        }
    }
    
    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            logActivity($_SESSION['user_id'], 'logout', 'User logged out');
        }
        
        // Clear remember token if exists
        if (isset($_COOKIE['remember_token'])) {
            $this->clearRememberToken($_SESSION['user_id'] ?? null);
            setcookie('remember_token', '', time() - 3600, '/');
        }
        
        // Destroy session
        session_destroy();
        session_start();
        
        return [
            'success' => true,
            'message' => 'Logged out successfully'
        ];
    }
    
    /**
     * Register new user
     */
    public function register($userData) {
        try {
            // Validate required fields
            $required = ['username', 'email', 'password', 'first_name', 'last_name', 'role'];
            foreach ($required as $field) {
                if (empty($userData[$field])) {
                    // Allow password to fallback to default
                    if ($field === 'password') {
                        $userData['password'] = DEFAULT_PASSWORD;
                    } else {
                        return [
                            'success' => false,
                            'message' => "Field '{$field}' is required"
                        ];
                    }
                }
            }
            
            // Validate email
            if (!isValidEmail($userData['email'])) {
                return [
                    'success' => false,
                    'message' => 'Invalid email address'
                ];
            }
            
            // Check if username exists
            if ($this->db->exists('users', 'username = ?', [$userData['username']])) {
                return [
                    'success' => false,
                    'message' => 'Username already exists'
                ];
            }
            
            // Check if email exists
            if ($this->db->exists('users', 'email = ?', [$userData['email']])) {
                return [
                    'success' => false,
                    'message' => 'Email already exists'
                ];
            }
            
            // Validate password strength
            if (strlen($userData['password']) < PASSWORD_MIN_LENGTH) {
                return [
                    'success' => false,
                    'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long'
                ];
            }
            
            // Hash password
            $userData['password'] = hashPassword($userData['password']);
            $userData['created_at'] = date('Y-m-d H:i:s');
            
            // Insert user
            $userId = $this->db->insert('users', $userData);
            
            if ($userId) {
                logActivity($userId, 'register', 'User account created');
                return [
                    'success' => true,
                    'message' => 'User registered successfully',
                    'user_id' => $userId
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Failed to create user account'
            ];
            
        } catch (Exception $e) {
            error_log('Registration error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred during registration'
            ];
        }
    }
    
    /**
     * Check if user is authenticated
     */
    public function isAuthenticated() {
        // Check session
        if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
            // Check session timeout
            if (isset($_SESSION['last_activity']) && 
                (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
                $this->logout();
                return false;
            }
            
            $_SESSION['last_activity'] = time();
            return true;
        }
        
        // Check remember token
        if (isset($_COOKIE['remember_token'])) {
            return $this->validateRememberToken($_COOKIE['remember_token']);
        }
        
        return false;
    }
    
    /**
     * Check if user has required role
     */
    public function hasRole($requiredRole) {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        if (!isset($_SESSION['user_role'])) {
            return false;
        }
        
        if (is_string($requiredRole)) {
            $requiredRole = [$requiredRole];
        }
        
        return in_array($_SESSION['user_role'], $requiredRole);
    }
    
    /**
     * Get current user data
     */
    public function getCurrentUser() {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        $user = $this->db->fetchRow(
            "SELECT * FROM users WHERE id = ? AND status = 'active'",
            [$_SESSION['user_id']]
        );
        
        return $user ? $this->getUserData($user) : null;
    }
    
    /**
     * Change password
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            $user = $this->db->fetchRow("SELECT password FROM users WHERE id = ?", [$userId]);
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found'
                ];
            }
            
            // Verify current password
            if (!verifyPassword($currentPassword, $user['password'])) {
                return [
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ];
            }
            
            // Validate new password
            if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
                return [
                    'success' => false,
                    'message' => 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long'
                ];
            }
            
            // Update password
            $hashedPassword = hashPassword($newPassword);
            $updated = $this->db->update('users', 
                ['password' => $hashedPassword], 
                'id = ?', 
                [$userId]
            );
            
            if ($updated) {
                logActivity($userId, 'password_change', 'Password changed');
                return [
                    'success' => true,
                    'message' => 'Password changed successfully'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Failed to change password'
            ];
            
        } catch (Exception $e) {
            error_log('Password change error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while changing password'
            ];
        }
    }
    
    /**
     * Reset password
     */
    public function resetPassword($email) {
        try {
            $user = $this->db->fetchRow("SELECT * FROM users WHERE email = ?", [$email]);
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'Email address not found'
                ];
            }
            
            // Generate reset token
            $token = generateToken();
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store reset token (you might want to create a password_resets table)
            $this->db->insert('password_resets', [
                'user_id' => $user['id'],
                'token' => $token,
                'expires_at' => $expires,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // Send reset email (implement email sending)
            // $this->sendPasswordResetEmail($user['email'], $token);
            
            return [
                'success' => true,
                'message' => 'Password reset link sent to your email',
                'token' => $token // Remove this in production
            ];
            
        } catch (Exception $e) {
            error_log('Password reset error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while processing password reset'
            ];
        }
    }
    
    /**
     * Create user session
     */
    private function createSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['role'] = $user['role']; // Add for Faculty panel compatibility
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['last_activity'] = time();
        
        // Add faculty_id for faculty role
        if (in_array($user['role'], ['faculty', 'faculty_head'])) {
            // Get faculty_id from faculties table based on user
            if (isset($user['faculty_id'])) {
                $_SESSION['faculty_id'] = $user['faculty_id'];
            } else {
                // If faculty_id not in users table, try to get it from faculties table
                // This is a fallback - you should add faculty_id column to users table
                $_SESSION['faculty_id'] = 1; // Default to first faculty
            }
        }
        
        // Regenerate session ID for security
        session_regenerate_id(true);
    }
    
    /**
     * Get sanitized user data
     */
    private function getUserData($user) {
        unset($user['password']); // Never return password
        return $user;
    }
    
    /**
     * Record failed login attempt
     */
    private function recordFailedAttempt($username) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $this->db->insert('login_attempts', [
            'username' => $username,
            'ip_address' => $ip,
            'attempted_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Clear failed login attempts
     */
    private function clearFailedAttempts($username) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $this->db->delete('login_attempts', 
            'username = ? AND ip_address = ?', 
            [$username, $ip]
        );
    }
    
    /**
     * Check if account is locked
     */
    private function isAccountLocked($username) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $lockoutTime = date('Y-m-d H:i:s', time() - LOCKOUT_TIME);
        
        $attempts = $this->db->count('login_attempts', 
            'username = ? AND ip_address = ? AND attempted_at > ?', 
            [$username, $ip, $lockoutTime]
        );
        
        return $attempts >= MAX_LOGIN_ATTEMPTS;
    }
    
    /**
     * Set remember token
     */
    private function setRememberToken($userId) {
        $token = generateToken();
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        // Store token in database
        $this->db->insert('remember_tokens', [
            'user_id' => $userId,
            'token' => hash('sha256', $token),
            'expires_at' => $expires,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        // Set cookie
        setcookie('remember_token', $token, strtotime('+30 days'), '/', '', false, true);
    }
    
    /**
     * Validate remember token
     */
    private function validateRememberToken($token) {
        $hashedToken = hash('sha256', $token);
        $tokenData = $this->db->fetchRow(
            "SELECT rt.*, u.* FROM remember_tokens rt 
             JOIN users u ON rt.user_id = u.id 
             WHERE rt.token = ? AND rt.expires_at > NOW() AND u.status = 'active'",
            [$hashedToken]
        );
        
        if ($tokenData) {
            $this->createSession($tokenData);
            return true;
        }
        
        return false;
    }
    
    /**
     * Clear remember token
     */
    private function clearRememberToken($userId) {
        if ($userId) {
            $this->db->delete('remember_tokens', 'user_id = ?', [$userId]);
        }
    }
} // End of Auth class

} // End of class_exists check