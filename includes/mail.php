<?php
/**
 * Email Utility Functions
 * Church Digital Library System
 */

// Get site email from settings or use default
function getSiteEmail() {
    // Try to get from database settings
    $db_path = dirname(__FILE__) . '/db.php';
    if (file_exists($db_path)) {
        require_once $db_path;
        global $pdo;
        if (isset($pdo)) {
            try {
                $stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'site_email' LIMIT 1");
                $result = $stmt->fetch();
                if ($result && !empty($result['setting_value'])) {
                    return $result['setting_value'];
                }
            } catch (Exception $e) {
                // Continue with default
            }
        }
    }
    
    // Default email - use a sensible fallback
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'casa-ucc.org';
    // Clean the host to make it a valid domain
    $host = preg_replace('/[^a-zA-Z0-9.-]/', '', $host);
    return 'noreply@' . $host;
}

// Get site URL for links
function getSiteURL() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'casa-ucc.org';
    // Clean the host
    $host = preg_replace('/[^a-zA-Z0-9.-]/', '', $host);
    return $protocol . '://' . $host;
}

// Get admin email
function getAdminEmail() {
    // Try to get from database settings
    $db_path = dirname(__FILE__) . '/db.php';
    if (file_exists($db_path)) {
        require_once $db_path;
        global $pdo;
        if (isset($pdo)) {
            try {
                $stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'admin_email' LIMIT 1");
                $result = $stmt->fetch();
                if ($result && !empty($result['setting_value'])) {
                    return $result['setting_value'];
                }
            } catch (Exception $e) {
                // Continue with default
            }
        }
    }
    
    // Default admin email
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'casa-ucc.org';
    $host = preg_replace('/[^a-zA-Z0-9.-]/', '', $host);
    return 'admin@' . $host;
}

/**
 * Send an email using PHP mail()
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $message Email body
 * @return bool True if sent successfully
 */
function sendEmail($to, $subject, $message) {
    $siteName = 'CASA-UCC Digital Library';
    $from = getSiteEmail();
    
    // Validate email addresses
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log("Mail Error: Invalid recipient email: $to");
        return false;
    }
    
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        error_log("Mail Error: Invalid sender email: $from");
        return false;
    }
    
    // Headers
    $headers = "From: $siteName <$from>\r\n";
    $headers .= "Reply-To: $from\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    
    // Wrap message in HTML template
    $htmlMessage = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #0056b3; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f9f9f9; }
            .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>' . $siteName . '</h1>
            </div>
            <div class="content">
                ' . $message . '
            </div>
            <div class="footer">
                <p>This is an automated message from ' . $siteName . '</p>
                <p>Please do not reply directly to this email.</p>
            </div>
        </div>
    </body>
    </html>
    ';
    
    // Send the email
    $result = mail($to, $subject, $htmlMessage, $headers);
    
    if (!$result) {
        // Log error but don't expose details to user
        error_log("Mail Error: Failed to send email to $to with subject: $subject");
        
        // Write to a log file as fallback
        $logDir = dirname(__FILE__) . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $logFile = $logDir . '/email_log.txt';
        $logEntry = date('Y-m-d H:i:s') . " | To: $to | Subject: $subject | Message: " . substr($message, 0, 500) . "\n";
        @file_put_contents($logFile, $logEntry, FILE_APPEND);
    }
    
    return $result;
}

/**
 * Send welcome email to new user
 */
function sendWelcomeEmail($email, $name) {
    $subject = 'Welcome to CASA-UCC Digital Library';
    $siteUrl = getSiteURL();
    
    $message = '
    <h2>Welcome, ' . htmlspecialchars($name) . '!</h2>
    <p>Thank you for registering with the CASA-UCC Digital Library.</p>
    <p>You can now:</p>
    <ul>
        <li>Browse and download resources from our library</li>
        <li>Bookmark your favorite content</li>
        <li>Access spiritual and academic materials</li>
    </ul>
    <p>Visit our library: <a href="' . $siteUrl . '/member/library.php">Click Here</a></p>
    <p>If you have any questions, feel free to contact us.</p>
    <p>God bless!<br>The CASA-UCC Team</p>
    ';
    
    return sendEmail($email, $subject, $message);
}

/**
 * Send password reset email
 */
function sendPasswordResetEmail($email, $name, $resetToken) {
    $subject = 'Password Reset - CASA-UCC Digital Library';
    $siteUrl = getSiteURL();
    $resetLink = $siteUrl . '/forgot-password.php?token=' . urlencode($resetToken);
    
    $message = '
    <h2>Hello, ' . htmlspecialchars($name) . '</h2>
    <p>We received a request to reset your password.</p>
    <p>Click the button below to reset your password:</p>
    <p><a href="' . htmlspecialchars($resetLink) . '" style="display: inline-block; padding: 12px 24px; background: #0056b3; color: white; text-decoration: none; border-radius: 5px;">Reset Password</a></p>
    <p>Or copy this link: ' . htmlspecialchars($resetLink) . '</p>
    <p>This link will expire in 1 hour.</p>
    <p>If you did not request this, please ignore this email.</p>
    ';
    
    return sendEmail($email, $subject, $message);
}

/**
 * Send notification to admin about new registration
 */
function notifyAdminOfNewUser($userName, $userEmail) {
    $adminEmail = getAdminEmail();
    $siteUrl = getSiteURL();
    $subject = 'New User Registration - CASA-UCC';
    
    $message = '
    <h2>New User Registration</h2>
    <p>A new user has registered on the site:</p>
    <ul>
        <li><strong>Name:</strong> ' . htmlspecialchars($userName) . '</li>
        <li><strong>Email:</strong> ' . htmlspecialchars($userEmail) . '</li>
        <li><strong>Date:</strong> ' . date('Y-m-d H:i:s') . '</li>
    </ul>
    <p>View all users: <a href="' . $siteUrl . '/admin/users.php">Admin Panel</a></p>
    ';
    
    return sendEmail($adminEmail, $subject, $message);
}
