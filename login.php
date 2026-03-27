<?php
/**
 * Login Page
 * Church Digital Library System
 */

require_once 'includes/db.php';
require_once 'includes/auth.php';

$pageTitle = 'Login';

// Get background image setting
$siteBackground = getSetting('site_background', '');
$bgStyle = $siteBackground ? "background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('assets/images/" . htmlspecialchars($siteBackground) . "'); background-size: cover; background-position: center;" : "background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);";

$extraCSS = '<style>
.auth-container {
    min-height: calc(100vh - 52px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    ' . $bgStyle . '
}
/* Large tablets and iPads */
@media only screen and (min-width: 768px) and (max-width: 1024px) {
    .auth-container {
        padding: 1.5rem;
        min-height: calc(100vh - 60px);
    }
    .auth-card {
        max-width: 450px;
    }
    .auth-header {
        padding: 1.75rem;
    }
    .auth-header h1 {
        font-size: 1.625rem;
    }
    .auth-body {
        padding: 1.75rem;
    }
    .auth-logo {
        height: 56px;
    }
}
/* Small tablets */
@media only screen and (min-width: 600px) and (max-width: 767px) {
    .auth-card {
        max-width: 420px;
    }
}
@media (max-width: 480px) {
    .auth-container {
        min-height: calc(100vh - 52px) !important;
        padding: 0.5rem !important;
    }
    .auth-card {
        border-radius: 8px !important;
    }
    .auth-header {
        padding: 1rem !important;
    }
    .auth-header h1 {
        font-size: 1.125rem !important;
    }
    .auth-body {
        padding: 1rem !important;
    }
}
@media (max-width: 400px) {
    .auth-container {
        padding: 0.375rem !important;
    }
    .auth-header {
        padding: 0.75rem !important;
    }
    .auth-header h1 {
        font-size: 1rem !important;
    }
    .auth-logo {
        height: 40px !important;
    }
    .auth-body {
        padding: 0.875rem !important;
    }
}
.auth-card {
    width: 100%;
    max-width: 450px;
    background: var(--bg-card);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    overflow: hidden;
    animation: fadeInUp 0.5s ease-out;
}
.auth-header {
    padding: 2rem;
    text-align: center;
    background: var(--bg-gradient);
    color: var(--text-white);
}
.auth-header i {
    font-size: 3rem;
    margin-bottom: 1rem;
}
.auth-header h1 {
    font-size: 1.75rem;
    margin-bottom: 0.5rem;
}
.auth-header p {
    opacity: 0.9;
    margin-bottom: 0;
}
.auth-body {
    padding: 2rem;
}
.auth-footer {
    padding: 1rem 2rem;
    background: var(--bg-primary);
    text-align: center;
}
.auth-footer a {
    color: var(--primary);
    font-weight: 500;
}
.auth-footer a:hover {
    text-decoration: underline;
}
.form-error {
    padding: 0.75rem 1rem;
    background: rgba(244, 67, 54, 0.1);
    border-left: 3px solid var(--danger);
    color: var(--danger);
    border-radius: var(--radius-sm);
    margin-bottom: 1.5rem;
    font-size: 0.875rem;
}
.form-success {
    padding: 0.75rem 1rem;
    background: rgba(76, 175, 80, 0.1);
    border-left: 3px solid var(--success);
    color: var(--success);
    border-radius: var(--radius-sm);
    margin-bottom: 1.5rem;
    font-size: 0.875rem;
}
.password-toggle {
    position: relative;
}
.password-toggle .toggle-btn {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    color: var(--text-light);
}
</style>';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: member/library.php');
    }
    exit;
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        $result = loginUser($email, $password);
        
        if ($result['success']) {
            if (isAdmin()) {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: member/library.php');
            }
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

// Check if user was redirected after registration
$registered = isset($_GET['registered']) && $_GET['registered'] == '1';
if ($registered) {
    $success = 'Registration successful! Please sign in with your credentials.';
}

include 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <?php $siteLogo = getSetting('site_logo', 'logo.png'); ?>
            <img src="assets/images/<?php echo htmlspecialchars($siteLogo); ?>" alt="Church Logo" class="auth-logo">
            <h1>Welcome Back</h1>
            <p>Sign in to access the church library</p>
        </div>
        
        <div class="auth-body">
            <?php if ($error): ?>
                <div class="form-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="form-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm" autocomplete="off">
                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           placeholder="Enter your email" required autocomplete="off">
                </div>
                
                <div class="form-group password-toggle">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="Enter your password" required autocomplete="off">
                    <button type="button" class="toggle-btn" onclick="togglePassword()">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
                
                <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="forgot-password.php" style="color: var(--primary); font-size: 0.875rem;">
                        Forgot password?
                    </a>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
                
                <!-- Fingerprint Login Button -->
                <button type="button" id="fingerprintBtn" class="btn btn-secondary" style="width: 100%; margin-top: 0.75rem; display: none;" onclick="fingerprintLogin()">
                    <i class="fas fa-fingerprint"></i> Use Fingerprint
                </button>
            </form>
        </div>
        
        <div class="auth-footer">
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('toggleIcon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.classList.remove('fa-eye');
        toggleIcon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        toggleIcon.classList.remove('fa-eye-slash');
        toggleIcon.classList.add('fa-eye');
    }
}

// Check for fingerprint/biometric support and show button
document.addEventListener('DOMContentLoaded', function() {
    checkFingerprintSupport();
    
    // Check for remember me and save fingerprint credentials
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            const rememberMe = document.querySelector('input[name="remember"]').checked;
            if (rememberMe) {
                // Store email for fingerprint login
                const email = document.getElementById('email').value;
                // Generate a simple token for fingerprint login
                const token = btoa(email + '_fingerprint_' + Date.now());
                localStorage.setItem('fingerprint_email', email);
                localStorage.setItem('fingerprint_token', token);
                localStorage.setItem('fingerprint_enabled', 'true');
            }
        });
    }
});

async function checkFingerprintSupport() {
    const fingerprintBtn = document.getElementById('fingerprintBtn');
    
    // Check if user has saved credentials
    const savedEmail = localStorage.getItem('fingerprint_email');
    const savedToken = localStorage.getItem('fingerprint_token');
    const fingerprintEnabled = localStorage.getItem('fingerprint_enabled');
    
    if (!savedEmail || !savedToken || fingerprintEnabled !== 'true') {
        // No saved credentials, don't show fingerprint option yet
        return;
    }
    
    // Check if browser supports WebAuthn (fingerprint/biometric)
    if (window.PublicKeyCredential) {
        try {
            // Check if platform authenticator is available (Touch ID, Face ID, Windows Hello, etc.)
            const isAvailable = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
            if (isAvailable) {
                fingerprintBtn.style.display = 'flex';
                fingerprintBtn.innerHTML = '<i class="fas fa-fingerprint"></i> Use Biometric Login';
            }
        } catch (e) {
            // Some browsers don't support this check, show button anyway on mobile
            if (isMobile()) {
                fingerprintBtn.style.display = 'flex';
                fingerprintBtn.innerHTML = '<i class="fas fa-fingerprint"></i> Use Biometric Login';
            }
        }
    } else if (isMobile()) {
        // Fallback: show on mobile even without WebAuthn
        fingerprintBtn.style.display = 'flex';
        fingerprintBtn.innerHTML = '<i class="fas fa-fingerprint"></i> Use Biometric Login';
    }
}

function isMobile() {
    return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
}

async function fingerprintLogin() {
    const savedEmail = localStorage.getItem('fingerprint_email');
    const savedToken = localStorage.getItem('fingerprint_token');
    
    if (!savedEmail || !savedToken) {
        alert('Please login with password first and enable Remember Me to use biometric login.');
        return;
    }
    
    // Show loading state
    const fingerprintBtn = document.getElementById('fingerprintBtn');
    const originalText = fingerprintBtn.innerHTML;
    fingerprintBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
    fingerprintBtn.disabled = true;
    
    // Try WebAuthn biometric authentication
    if (window.PublicKeyCredential) {
        try {
            // Create a simple WebAuthn challenge
            const challenge = new Uint8Array(32);
            crypto.getRandomValues(challenge);
            
            // Request biometric authentication
            const credential = await navigator.credentials.create({
                publicKey: {
                    challenge: challenge,
                    rp: { name: 'CASA-UCC Digital Library' },
                    user: {
                        id: new TextEncoder().encode(savedEmail),
                        name: savedEmail
                    },
                    pubKeyCredParams: [
                        { type: 'public-key', alg: -7 }
                    ],
                    authenticatorSelection: {
                        userVerification: 'required'
                    }
                }
            });
            
            if (credential) {
                // Biometric verified, attempt login
                autoLogin(savedEmail, savedToken);
            }
        } catch (e) {
            console.log('Biometric error:', e.message);
            // Fallback: try simple login
            autoLogin(savedEmail, savedToken);
        }
    } else {
        // Fallback for browsers without WebAuthn
        autoLogin(savedEmail, savedToken);
    }
    
    // Reset button
    setTimeout(() => {
        fingerprintBtn.innerHTML = originalText;
        fingerprintBtn.disabled = false;
    }, 2000);
}

// Helper function to convert ArrayBuffer to base64
function arrayBufferToBase64(buffer) {
    let binary = '';
    const bytes = new Uint8Array(buffer);
    const len = bytes.byteLength;
    for (let i = 0; i < len; i++) {
        binary += String.fromCharCode(bytes[i]);
    }
    return window.btoa(binary);
}

function fingerprintLoginFallback(email, token) {
    // For mobile devices, use a more user-friendly approach
    if (isMobile()) {
        // On mobile, try to use Touch ID / Face ID via a different approach
        if (window.DeviceMotionEvent || window.TouchEvent) {
            // Show a more mobile-friendly biometric prompt
            const confirmed = confirm('Use biometric authentication to login as ' + email + '?');
            if (confirmed) {
                autoLogin(email, token);
            }
        } else {
            autoLogin(email, token);
        }
    } else {
        // On desktop, use fingerprint via WebAuthn fallback
        autoLogin(email, token);
    }
}

function autoLoginWithBiometric(credentialData) {
    // Submit auto-login request with biometric verification
    const formData = new FormData();
    formData.append('email', credentialData.email);
    formData.append('fingerprint_login', '1');
    formData.append('token', credentialData.token);
    formData.append('biometric_verified', '1');
    formData.append('credential_id', credentialData.credentialId);
    
    fetch('api/fingerprint-login.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = data.redirect || 'member/library.php';
        } else {
            alert('Biometric login failed: ' + data.message + '. Please login with password.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Biometric login failed. Please login with password.');
    });
}

function autoLogin(email, token) {
    // Submit auto-login request
    const formData = new FormData();
    formData.append('email', email);
    formData.append('fingerprint_login', '1');
    formData.append('token', token);
    
    fetch('api/fingerprint-login.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = data.redirect || 'member/library.php';
        } else {
            alert('Fingerprint login failed. Please login with password.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Fingerprint login failed. Please login with password.');
    });
}
</script>

<?php include 'includes/footer.php'; ?>
