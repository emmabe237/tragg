<?php
/**
 * Registration Page
 * Church Digital Library System
 */

require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/mail.php';

$pageTitle = 'Register';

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
        max-width: 500px;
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
        max-width: 450px;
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
    max-width: 500px;
    background: rgba(255, 255, 255, 0.85);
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
.password-strength {
    height: 4px;
    background: var(--border-color);
    border-radius: 2px;
    margin-top: 0.5rem;
    overflow: hidden;
}
.password-strength-bar {
    height: 100%;
    width: 0;
    transition: var(--transition);
}
.password-strength-bar.weak { width: 33%; background: var(--danger); }
.password-strength-bar.medium { width: 66%; background: var(--warning); }
.password-strength-bar.strong { width: 100%; background: var(--success); }
.terms-checkbox {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
}
.terms-checkbox input {
    margin-top: 0.25rem;
}
.terms-checkbox label {
    font-size: 0.875rem;
    color: var(--text-secondary);
}
.terms-checkbox a {
    color: var(--primary);
}
</style>';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: member/library.php');
    exit;
}

$error = '';
$success = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $terms = $_POST['terms'] ?? '';
    $securityQ1 = sanitize($_POST['security_question1'] ?? '');
    $securityA1 = sanitize($_POST['security_answer1'] ?? '');
    $securityQ2 = sanitize($_POST['security_question2'] ?? '');
    $securityA2 = sanitize($_POST['security_answer2'] ?? '');
    
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif (empty($terms)) {
        $error = 'Please accept the terms and conditions';
    } elseif (empty($securityQ1) || empty($securityA1) || empty($securityQ2) || empty($securityA2)) {
        $error = 'Please answer both security questions';
    } else {
        $result = registerUser($name, $email, $password, 'member', $securityQ1, $securityA1, $securityQ2, $securityA2);
        
        if ($result['success']) {
            // Send welcome email
            sendWelcomeEmail($email, $name);
            
            // Redirect to login page after successful registration
            header('Location: login.php?registered=1');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

include 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <?php $siteLogo = getSetting('site_logo', 'logo.png'); ?>
            <img src="assets/images/<?php echo htmlspecialchars($siteLogo); ?>" alt="Church Logo" class="auth-logo" style="height: 60px; margin-bottom: 1rem;">
            <i class="fas fa-user-plus"></i>
            <h1>Create Account</h1>
            <p>Join our church library community</p>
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
            
            <form method="POST" action="" id="registerForm" autocomplete="off">
                <div class="form-group">
                    <label for="name" class="form-label">Full Name</label>
                    <input type="text" id="name" name="name" class="form-control" 
                           placeholder="Enter your full name" required autocomplete="off">
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           placeholder="Enter your email" required autocomplete="off">
                </div>
                
                <div class="form-group password-toggle">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="Create a password" required minlength="6"
                           onkeyup="checkPasswordStrength(this.value)">
                    <button type="button" class="toggle-btn" onclick="togglePassword('password', 'toggleIcon1')">
                        <i class="fas fa-eye" id="toggleIcon1"></i>
                    </button>
                    <div class="password-strength">
                        <div class="password-strength-bar" id="strengthBar"></div>
                    </div>
                </div>
                
                <div class="form-group password-toggle">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                           placeholder="Confirm your password" required>
                    <button type="button" class="toggle-btn" onclick="togglePassword('confirm_password', 'toggleIcon2')">
                        <i class="fas fa-eye" id="toggleIcon2"></i>
                    </button>
                </div>
                
                <!-- Security Questions -->
                <div class="form-group">
                    <label for="security_question1" class="form-label">Security Question 1</label>
                    <select id="security_question1" name="security_question1" class="form-control" required>
                        <option value="">Select a security question</option>
                        <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
                        <option value="What is the name of your first pet?">What is the name of your first pet?</option>
                        <option value="What city were you born in?">What city were you born in?</option>
                        <option value="What is the name of your first school?">What is the name of your first school?</option>
                        <option value="What is your favorite color?">What is your favorite color?</option>
                        <option value="What is your favorite food?">What is your favorite food?</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="security_answer1" class="form-label">Answer 1</label>
                    <input type="text" id="security_answer1" name="security_answer1" class="form-control" 
                           placeholder="Enter your answer" required>
                </div>
                
                <div class="form-group">
                    <label for="security_question2" class="form-label">Security Question 2</label>
                    <select id="security_question2" name="security_question2" class="form-control" required>
                        <option value="">Select a security question</option>
                        <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
                        <option value="What is the name of your first pet?">What is the name of your first pet?</option>
                        <option value="What city were you born in?">What city were you born in?</option>
                        <option value="What is the name of your first school?">What is the name of your first school?</option>
                        <option value="What is your favorite color?">What is your favorite color?</option>
                        <option value="What is your favorite food?">What is your favorite food?</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="security_answer2" class="form-label">Answer 2</label>
                    <input type="text" id="security_answer2" name="security_answer2" class="form-control" 
                           placeholder="Enter your answer" required>
                </div>
                
                <div class="form-group terms-checkbox">
                    <input type="checkbox" id="terms" name="terms" value="1">
                    <label for="terms">
                        I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>
        </div>
        
        <div class="auth-footer">
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </div>
</div>

<script>
function togglePassword(inputId, iconId) {
    const passwordInput = document.getElementById(inputId);
    const toggleIcon = document.getElementById(iconId);
    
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

function checkPasswordStrength(password) {
    const strengthBar = document.getElementById('strengthBar');
    strengthBar.className = 'password-strength-bar';
    
    if (password.length === 0) {
        strengthBar.style.width = '0';
    } else if (password.length < 6) {
        strengthBar.classList.add('weak');
    } else if (password.length < 10) {
        strengthBar.classList.add('medium');
    } else {
        strengthBar.classList.add('strong');
    }
}
</script>

<?php include 'includes/footer.php'; ?>
