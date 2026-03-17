<?php
/**
 * Authentication Functions
 * Kabahagi System
 */

require_once __DIR__ . '/db.php';

session_start();

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Check if user has admin role
 * @return bool
 */
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Check if user has supervisor role
 * @return bool
 */
function isSupervisor() {
    return isLoggedIn() && isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'supervisor');
}

/**
 * Require login - redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /kabahagi-system/login.php');
        exit();
    }
}

/**
 * Require admin - redirect if not admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: /kabahagi-system/index.php');
        exit();
    }
}

/**
 * Login user
 * @param string $username
 * @param string $password
 * @return array Result with success status and message
 */
function login($username, $password) {
    $conn = getDBConnection();
    $username = escapeString($username);
    
    $query = "SELECT id, username, password, full_name, role, is_active 
              FROM users 
              WHERE username = '$username' AND is_active = 1 
              LIMIT 1";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            
            // Update last login
            $update_query = "UPDATE users SET last_login = NOW() WHERE id = " . $user['id'];
            $conn->query($update_query);
            
            return [
                'success' => true,
                'message' => 'Login successful',
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'full_name' => $user['full_name'],
                    'role' => $user['role']
                ]
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Invalid username or password'
            ];
        }
    } else {
        return [
            'success' => false,
            'message' => 'Invalid username or password'
        ];
    }
}

/**
 * Logout user
 */
function logout() {
    $_SESSION = array();
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    session_destroy();
}

/**
 * Get current user information
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'role' => $_SESSION['role']
    ];
}

/**
 * Change user password
 * @param int $user_id
 * @param string $old_password
 * @param string $new_password
 * @return array Result
 */
function changePassword($user_id, $old_password, $new_password) {
    $conn = getDBConnection();
    $user_id = (int)$user_id;
    
    // Get current password
    $query = "SELECT password FROM users WHERE id = $user_id LIMIT 1";
    $result = $conn->query($query);
    
    if (!$result || $result->num_rows === 0) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    $user = $result->fetch_assoc();
    
    // Verify old password
    if (!password_verify($old_password, $user['password'])) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    // Hash new password
    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update password
    $update_query = "UPDATE users SET password = '" . escapeString($new_password_hash) . "' WHERE id = $user_id";
    
    if ($conn->query($update_query)) {
        return ['success' => true, 'message' => 'Password changed successfully'];
    } else {
        return ['success' => false, 'message' => 'Error updating password: ' . $conn->error];
    }
}











