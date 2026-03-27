<?php
/**
 * Fingerprint Login API
 * Handles biometric/fingerprint login requests
 * Supports both simple token-based and WebAuthn biometric authentication
 */

header('Content-Type: application/json');
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Allow cross-origin requests for mobile apps if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Handle GET request for WebAuthn challenge
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'getChallenge') {
    $email = sanitize($_GET['email'] ?? '');
    
    if (empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Email is required']);
        exit;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }
    
    // Check if user exists
    try {
        $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }
        
        // Generate a random challenge for WebAuthn (32 bytes = 256 bits)
        $challenge = bin2hex(random_bytes(32));
        
        // Store challenge in session for verification (with expiration)
        $_SESSION['fingerprint_challenge'] = $challenge;
        $_SESSION['fingerprint_challenge_time'] = time();
        $_SESSION['fingerprint_challenge_email'] = $email;
        
        // Generate a fingerprint token for this user if not exists
        $fingerprintToken = generateFingerprintToken($pdo, $user['id']);
        
        echo json_encode([
            'success' => true,
            'challenge' => base64_encode(hex2bin($challenge)),
            'userId' => $user['id'],
            'fingerprintToken' => $fingerprintToken
        ]);
        
    } catch (PDOException $e) {
        error_log("Get challenge error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to generate challenge']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$email = sanitize($_POST['email'] ?? '');
$token = $_POST['token'] ?? '';
$biometricVerified = isset($_POST['biometric_verified']) && $_POST['biometric_verified'] === '1';

// Validate input
if (empty($email) || empty($token)) {
    echo json_encode(['success' => false, 'message' => 'Missing credentials']);
    exit;
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Check if user exists and token is valid
try {
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // Verify the token
    $tokenValid = verifyFingerprintToken($pdo, $user['id'], $token);
    
    // If biometric was verified and token check failed, also check session challenge
    if (!$tokenValid && $biometricVerified) {
        // Verify session challenge
        if (isset($_SESSION['fingerprint_challenge']) && 
            isset($_SESSION['fingerprint_challenge_email']) && 
            $_SESSION['fingerprint_challenge_email'] === $email) {
            
            // Check if challenge is not expired (5 minutes)
            $challengeAge = time() - ($_SESSION['fingerprint_challenge_time'] ?? 0);
            if ($challengeAge < 300) {
                $tokenValid = true;
            }
        }
    }
    
    if (!$tokenValid) {
        echo json_encode(['success' => false, 'message' => 'Invalid token']);
        exit;
    }
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['fingerprint_login'] = true;
    
    // Log the activity
    $loginType = $biometricVerified ? 'biometric_login' : 'fingerprint_login';
    logActivity($loginType, 'User logged in via ' . ($biometricVerified ? 'biometric (Touch ID/Face ID)' : 'fingerprint'));
    
    // Clear challenge after successful login
    unset($_SESSION['fingerprint_challenge']);
    unset($_SESSION['fingerprint_challenge_time']);
    unset($_SESSION['fingerprint_challenge_email']);
    
    // Determine redirect URL
    $redirect = 'member/library.php';
    if ($user['role'] === 'admin') {
        $redirect = 'admin/dashboard.php';
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Login successful',
        'redirect' => $redirect
    ]);
    
} catch (PDOException $e) {
    error_log("Fingerprint login error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Login failed']);
}

/**
 * Generate a secure fingerprint token for a user
 */
function generateFingerprintToken($pdo, $userId) {
    // Check if user already has a fingerprint token
    try {
        $stmt = $pdo->prepare("SELECT fingerprint_token FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        
        if (!empty($result['fingerprint_token'])) {
            return $result['fingerprint_token'];
        }
    } catch (PDOException $e) {
        // Column might not exist, continue with token generation
    }
    
    // Generate a new secure token
    $token = bin2hex(random_bytes(32));
    
    // Try to store in database (if column exists)
    try {
        $stmt = $pdo->prepare("UPDATE users SET fingerprint_token = ? WHERE id = ?");
        $stmt->execute([$token, $userId]);
    } catch (PDOException $e) {
        // Column doesn't exist, that's okay - we'll use session-based tokens
        error_log("Fingerprint token column might not exist: " . $e->getMessage());
    }
    
    return $token;
}

/**
 * Verify a fingerprint token
 */
function verifyFingerprintToken($pdo, $userId, $token) {
    if (empty($token)) {
        return false;
    }
    
    // Check against database token if it exists
    try {
        $stmt = $pdo->prepare("SELECT fingerprint_token FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        
        if (!empty($result['fingerprint_token'])) {
            // Use hash_equals for timing-safe comparison
            return hash_equals($result['fingerprint_token'], $token);
        }
    } catch (PDOException $e) {
        // Column doesn't exist
    }
    
    // Fallback: check against a computed token (less secure but functional)
    // This uses a different salt format to distinguish from old tokens
    $computedToken = hash('sha256', $userId . '_fingerprint_secure_salt_' . $userId);
    
    // Check both formats for backward compatibility
    return hash_equals($computedToken, $token) || 
           hash_equals(md5($userId . $token . 'fingerprint_salt'), $token);
}
