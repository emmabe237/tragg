<?php
/**
 * Database Connection File
 * Church Digital Library System
 */

// Database configuration
define('DB_HOST', 'sql212.infinityfree.com');
define('DB_NAME', 'if0_41430133_officialdb');
define('DB_USER', 'if0_41430133');
define('DB_PASS', 'dotcomgh12AB');

try {
    // Create PDO connection
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log("Database Connection Error: " . $e->getMessage());
    die("Database connection failed. Please contact the administrator.");
}

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Site configuration
define('SITE_NAME', 'CASA-UCC Official Page');
define('SITE_URL', 'casaofficial.great-site.net');
define('UPLOAD_DIR', dirname(__FILE__) . '/../uploads/');
define('UPLOAD_URL', 'uploads/');
define('MAX_FILE_SIZE', 100 * 1024 * 1024); // 100MB

// Allowed file types
define('ALLOWED_TYPES', [
    'document' => ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain'],
    'video' => ['video/mp4', 'video/webm', 'video/ogg'],
    'image' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
    'audio' => ['audio/mpeg', 'audio/wav', 'audio/ogg']
]);

// Allowed file extensions
define('ALLOWED_EXTENSIONS', [
    'document' => ['pdf', 'doc', 'docx', 'txt'],
    'video' => ['mp4', 'webm', 'ogg'],
    'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    'audio' => ['mp3', 'wav', 'ogg']
]);

/**
 * Helper function to sanitize input
 */
function sanitize($data) {
    global $pdo;
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = sanitize($value);
        }
        return $data;
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Get current user
 */
function getCurrentUser() {
    if (isset($_SESSION['user_id'])) {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
    return null;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Log activity
 */
function logActivity($action, $description = '') {
    global $pdo;
    $userId = $_SESSION['user_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $description, $ip]);
    } catch (PDOException $e) {
        error_log("Activity Log Error: " . $e->getMessage());
    }
}

/**
 * Upload file function
 */
function uploadFile($file, $category = 'documents') {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File size exceeds maximum limit'];
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExt = ALLOWED_EXTENSIONS[$category] ?? [];
    
    if (!in_array($ext, $allowedExt)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }
    
    $newFilename = uniqid() . '_' . time() . '.' . $ext;
    $uploadPath = UPLOAD_DIR . $newFilename;
    
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return [
            'success' => true,
            'filename' => $newFilename,
            'path' => $newFilename,
            'size' => $file['size']
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to move uploaded file'];
}

/**
 * Get file type from extension
 */
function getFileType($extension) {
    $extension = strtolower($extension);
    foreach (ALLOWED_EXTENSIONS as $type => $exts) {
        if (in_array($extension, $exts)) {
            return $type;
        }
    }
    return 'document';
}

/**
 * Get site setting
 */
function getSetting($key, $default = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['setting_value'] : $default;
    } catch (PDOException $e) {
        return $default;
    }
}

/**
 * Update site setting
 */
function updateSetting($key, $value) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) 
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        return $stmt->execute([$key, $value]);
    } catch (PDOException $e) {
        error_log("Update Setting Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all site settings
 */
function getAllSettings() {
    global $pdo;
    $settings = [];
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (PDOException $e) {
        error_log("Get Settings Error: " . $e->getMessage());
    }
    return $settings;
}

/**
 * Upload logo or background image
 */
function uploadSiteImage($file, $type = 'logo') {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mimeType = mime_content_type($file['tmp_name']);
    
    if (!in_array($ext, $allowedExts) || !in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'message' => 'File type not allowed. Only JPG, PNG, GIF, WebP allowed.'];
    }
    
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'File size exceeds 5MB limit'];
    }
    
    $uploadDir = dirname(__FILE__) . '/../assets/images/';
    $filename = $type . '_' . time() . '.' . $ext;
    $uploadPath = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return [
            'success' => true,
            'filename' => $filename,
            'path' => 'assets/images/' . $filename
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to upload file'];
}
