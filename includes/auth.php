<?php
/**
 * Authentication Functions
 * Church Digital Library System
 */

$db_path = dirname(__FILE__) . '/db.php';
require_once $db_path;

/**
 * Register a new user
 */
function registerUser($name, $email, $password, $role = 'member', $securityQ1 = null, $securityA1 = null, $securityQ2 = null, $securityA2 = null) {
    global $pdo;
    
    // DEBUG: Log registration attempt
    error_log("DEBUG: Registration attempt for email: " . $email);
    
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        error_log("DEBUG: Email already exists: " . $email);
        return ['success' => false, 'message' => 'Email already registered'];
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    error_log("DEBUG: Password hashed successfully");
    
    // Insert user
    try {
        // First, try the insert with security questions
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, security_question1, security_answer1, security_question2, security_answer2) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $hashedPassword, $role, $securityQ1, $securityA1, $securityQ2, $securityA2]);
        
        logActivity('register', 'New user registered: ' . $email);
        
        error_log("DEBUG: Registration successful for: " . $email);
        return ['success' => true, 'message' => 'Registration successful'];
    } catch (PDOException $e) {
        error_log("Registration Error: " . $e->getMessage());
        error_log("SQL State: " . $e->getCode());
        
        // If the first insert failed (likely due to missing columns), try without security questions
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashedPassword, $role]);
            
            logActivity('register', 'New user registered: ' . $email);
            
            error_log("DEBUG: Registration successful (fallback) for: " . $email);
            return ['success' => true, 'message' => 'Registration successful'];
        } catch (PDOException $e2) {
            error_log("Registration Fallback Error: " . $e2->getMessage());
            return ['success' => false, 'message' => 'Registration failed: ' . $e2->getMessage()];
        }
    }
}

/**
 * Login user
 */
function loginUser($email, $password) {
    global $pdo;
    
    // DEBUG: Log login attempt
    error_log("DEBUG: Login attempt for email: " . $email);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        error_log("DEBUG: User not found for email: " . $email);
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    error_log("DEBUG: User found, ID: " . $user['id'] . ", email: " . $user['email']);
    error_log("DEBUG: Stored password hash starts with: " . substr($user['password'], 0, 10));
    
    $verifyResult = false;
    
    // Check if password is a bcrypt hash (starts with $2y$ or $2a$)
    if (preg_match('/^\$2[ay]\$.{56}$/', $user['password'])) {
        // It's a bcrypt hash, use password_verify
        error_log("DEBUG: Using password_verify for bcrypt hash");
        $verifyResult = password_verify($password, $user['password']);
    } else {
        // Not a bcrypt hash - might be plain text or old MD5
        error_log("DEBUG: Password is not bcrypt, checking plain text match");
        // Try plain text comparison as fallback
        if ($password === $user['password']) {
            error_log("DEBUG: Plain text password matched, re-hashing for future logins");
            $verifyResult = true;
            
            // Re-hash the password for future logins
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            try {
                $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $updateStmt->execute([$newHash, $user['id']]);
                error_log("DEBUG: Password re-hashed and updated in database");
            } catch (PDOException $e) {
                error_log("DEBUG: Failed to re-hash password: " . $e->getMessage());
            }
        } else {
            error_log("DEBUG: Plain text password did not match");
        }
    }
    
    error_log("DEBUG: Final password verification result: " . ($verifyResult ? 'true' : 'false'));
    
    if (!$verifyResult) {
        error_log("DEBUG: Password verification failed for user ID: " . $user['id']);
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    error_log("DEBUG: Password verified successfully for user ID: " . $user['id']);
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['avatar'] = $user['avatar'];
    
    error_log("DEBUG: Session data set - user_id: " . $_SESSION['user_id'] . ", role: " . $_SESSION['role']);
    
    logActivity('login', 'User logged in: ' . $email);
    
    error_log("DEBUG: Login successful, returning success");
    return ['success' => true, 'message' => 'Login successful', 'user' => $user];
}

/**
 * Logout user
 */
function logoutUser() {
    if (isset($_SESSION['user_id'])) {
        logActivity('logout', 'User logged out');
    }
    
    session_unset();
    session_destroy();
    
    return ['success' => true, 'message' => 'Logged out successfully'];
}

/**
 * Update user profile
 */
function updateProfile($userId, $name, $avatar = null) {
    global $pdo;
    
    try {
        if ($avatar) {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, avatar = ? WHERE id = ?");
            $stmt->execute([$name, $avatar, $userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->execute([$name, $userId]);
        }
        
        $_SESSION['name'] = $name;
        if ($avatar) {
            $_SESSION['avatar'] = $avatar;
        }
        
        return ['success' => true, 'message' => 'Profile updated successfully'];
    } catch (PDOException $e) {
        error_log("Profile Update Error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update profile'];
    }
}

/**
 * Change password
 */
function changePassword($userId, $currentPassword, $newPassword) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!password_verify($currentPassword, $user['password'])) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashedPassword, $userId]);
        
        logActivity('password_change', 'User changed password');
        
        return ['success' => true, 'message' => 'Password changed successfully'];
    } catch (PDOException $e) {
        error_log("Password Change Error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to change password'];
    }
}

/**
 * Get all users (admin only)
 */
function getAllUsers($search = '', $limit = 20, $offset = 0) {
    global $pdo;
    
    if ($search) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $searchTerm = "%$search%";
        $stmt->execute([$searchTerm, $searchTerm, $limit, $offset]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $stmt->execute([$limit, $offset]);
    }
    
    return $stmt->fetchAll();
}

/**
 * Get user count
 */
function getUserCount() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    return $stmt->fetch()['count'];
}

/**
 * Delete user
 */
function deleteUser($userId) {
    global $pdo;
    
    if ($userId == $_SESSION['user_id']) {
        return ['success' => false, 'message' => 'Cannot delete your own account'];
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        
        logActivity('user_delete', 'User deleted: ID ' . $userId);
        
        return ['success' => true, 'message' => 'User deleted successfully'];
    } catch (PDOException $e) {
        error_log("Delete User Error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete user'];
    }
}

/**
 * Get user security questions for password recovery
 */
function getUserSecurityQuestions($email) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id, name, security_question1, security_question2 FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    return [
        'success' => true,
        'user_id' => $user['id'],
        'name' => $user['name'],
        'question1' => $user['security_question1'],
        'question2' => $user['security_question2']
    ];
}

/**
 * Verify security answers and reset password
 */
function verifySecurityAnswersAndResetPassword($userId, $answer1, $answer2, $newPassword) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT security_answer1, security_answer2 FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    // Check answers (case-insensitive)
    $answer1Match = strtolower(trim($answer1)) === strtolower(trim($user['security_answer1']));
    $answer2Match = strtolower(trim($answer2)) === strtolower(trim($user['security_answer2']));
    
    if (!$answer1Match || !$answer2Match) {
        return ['success' => false, 'message' => 'Security answers are incorrect'];
    }
    
    // Update password
    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashedPassword, $userId]);
        
        logActivity('password_reset', 'User reset password via security questions');
        
        return ['success' => true, 'message' => 'Password reset successfully'];
    } catch (PDOException $e) {
        error_log("Password Reset Error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to reset password'];
    }
}
