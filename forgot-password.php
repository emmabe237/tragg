<?php
/**
 * Forgot Password Page
 * Password recovery using security questions
 */

require_once 'includes/db.php';
require_once 'includes/auth.php';

$pageTitle = 'Forgot Password';

// Get background image setting
$siteBackground = getSetting('site_background', '');
$bgStyle = $siteBackground ? "background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('assets/images/" . htmlspecialchars($siteBackground) . "'); background-size: cover; background-position: center;" : "background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);";

$extraCSS = '<style>
.auth-container {
    min-height: calc(100vh - 52px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0.75rem;
    ' . $bgStyle . '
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
.step-indicator {
    display: flex;
    justify-content: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
}
.step {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: var(--border-color);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.875rem;
    font-weight: 600;
}
.step.active {
    background: var(--primary);
    color: white;
}
.step.completed {
    background: var(--success);
    color: white;
}
.security-question-box {
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 8px;
    margin-bottom: 1rem;
}
.security-question-box label {
    font-weight: 600;
    color: var(--text-primary);
    display: block;
    margin-bottom: 0.5rem;
}
.security-question-box p {
    color: var(--text-secondary);
    font-size: 0.9rem;
    margin: 0;
}
</style>';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$userData = null;
$currentStep = 1;

// Check session for current step
if (isset($_SESSION['reset_step'])) {
    $currentStep = $_SESSION['reset_step'];
}

// Step 1: Verify email exists
if (isset($_POST['action']) && $_POST['action'] === 'verify_email') {
    $email = sanitize($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address';
    } else {
        $result = getUserSecurityQuestions($email);
        
        if ($result['success']) {
            if (empty($result['question1']) || empty($result['question2'])) {
                $error = 'This account does not have security questions set. Please contact administrator.';
            } else {
                $userData = $result;
                $_SESSION['reset_user_id'] = $result['user_id'];
                $_SESSION['reset_user_questions'] = [
                    'question1' => $result['question1'],
                    'question2' => $result['question2']
                ];
                $_SESSION['reset_step'] = 2;
                $currentStep = 2;
            }
        } else {
            $error = 'No account found with this email address';
        }
    }
}

// Step 2: Verify security answers
if (isset($_POST['action']) && $_POST['action'] === 'verify_answers') {
    $userId = $_SESSION['reset_user_id'] ?? 0;
    $answer1 = $_POST['security_answer1'] ?? '';
    $answer2 = $_POST['security_answer2'] ?? '';
    
    if (empty($answer1) || empty($answer2)) {
        $error = 'Please answer both security questions';
        $currentStep = 2;
    } else {
        $stmt = $pdo->prepare("SELECT security_answer1, security_answer2 FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $error = 'Session expired. Please start over.';
            $currentStep = 1;
            unset($_SESSION['reset_user_id'], $_SESSION['reset_user_questions'], $_SESSION['reset_step']);
        } else {
            // Check answers (case-insensitive)
            $answer1Match = strtolower(trim($answer1)) === strtolower(trim($user['security_answer1']));
            $answer2Match = strtolower(trim($answer2)) === strtolower(trim($user['security_answer2']));
            
            if ($answer1Match && $answer2Match) {
                $_SESSION['reset_step'] = 3;
                $currentStep = 3;
            } else {
                $error = 'Security answers are incorrect. Please try again.';
                $currentStep = 2;
            }
        }
    }
}

// Step 3: Set new password
if (isset($_POST['action']) && $_POST['action'] === 'set_password') {
    $userId = $_SESSION['reset_user_id'] ?? 0;
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($newPassword) || empty($confirmPassword)) {
        $error = 'Please enter and confirm your new password';
        $currentStep = 3;
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match';
        $currentStep = 3;
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters';
        $currentStep = 3;
    } elseif (!$userId) {
        $error = 'Session expired. Please start over.';
        $currentStep = 1;
        unset($_SESSION['reset_user_id'], $_SESSION['reset_user_questions'], $_SESSION['reset_step']);
    } else {
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $userId]);
            
            logActivity('password_reset', 'User reset password via security questions');
            
            $success = 'Password reset successfully! You can now login with your new password.';
            unset($_SESSION['reset_user_id'], $_SESSION['reset_user_questions'], $_SESSION['reset_step']);
            $currentStep = 4;
        } catch (PDOException $e) {
            $error = 'Failed to reset password. Please try again.';
            $currentStep = 3;
        }
    }
}

// Reset session
if (isset($_POST['action']) && $_POST['action'] === 'reset') {
    unset($_SESSION['reset_user_id'], $_SESSION['reset_user_questions'], $_SESSION['reset_step']);
    $currentStep = 1;
}

include 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <?php $siteLogo = getSetting('site_logo', 'logo.png'); ?>
            <img src="assets/images/<?php echo htmlspecialchars($siteLogo); ?>" alt="Church Logo" class="auth-logo" style="height: 60px; margin-bottom: 1rem;">
            <h1>Reset Password</h1>
            <p>Answer security questions to recover your account</p>
        </div>
        
        <div class="auth-body">
            <!-- Step Indicator -->
            <div class="step-indicator">
                <div class="step <?php echo $currentStep >= 1 ? 'active' : ''; echo $currentStep > 1 ? ' completed' : ''; ?>">1</div>
                <div class="step <?php echo $currentStep >= 2 ? 'active' : ''; echo $currentStep > 2 ? ' completed' : ''; ?>">2</div>
                <div class="step <?php echo $currentStep >= 3 ? 'active' : ''; ?>">3</div>
            </div>
            
            <?php if ($error): ?>
                <div class="form-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="form-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="login.php" class="btn btn-primary">Go to Login</a>
                </div>
            <?php elseif ($currentStep === 1): ?>
                <!-- Step 1: Enter Email -->
                <form method="POST" action="">
                    <input type="hidden" name="action" value="verify_email">
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               placeholder="Enter your registered email" required
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-search"></i> Find Account
                    </button>
                </form>
            
            <?php elseif ($currentStep === 2): ?>
                <!-- Step 2: Answer Security Questions -->
                <form method="POST" action="">
                    <input type="hidden" name="action" value="verify_answers">
                    
                    <div class="security-question-box">
                        <label>Security Question 1</label>
                        <p><?php echo htmlspecialchars($_SESSION['reset_user_questions']['question1'] ?? ''); ?></p>
                    </div>
                    <div class="form-group">
                        <input type="text" id="security_answer1" name="security_answer1" class="form-control" 
                               placeholder="Enter your answer" required>
                    </div>
                    
                    <div class="security-question-box">
                        <label>Security Question 2</label>
                        <p><?php echo htmlspecialchars($_SESSION['reset_user_questions']['question2'] ?? ''); ?></p>
                    </div>
                    <div class="form-group">
                        <input type="text" id="security_answer2" name="security_answer2" class="form-control" 
                               placeholder="Enter your answer" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-check"></i> Verify Answers
                    </button>
                    
                    <button type="submit" name="action" value="reset" class="btn btn-outline" style="width: 100%; margin-top: 0.5rem;">
                        <i class="fas fa-arrow-left"></i> Start Over
                    </button>
                </form>
            
            <?php elseif ($currentStep === 3): ?>
                <!-- Step 3: Set New Password -->
                <form method="POST" action="">
                    <input type="hidden" name="action" value="set_password">
                    
                    <div class="form-group password-toggle">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" 
                               placeholder="Enter new password" required minlength="6">
                        <button type="button" class="toggle-btn" onclick="togglePassword('new_password', 'toggleIcon1')">
                            <i class="fas fa-eye" id="toggleIcon1"></i>
                        </button>
                    </div>
                    
                    <div class="form-group password-toggle">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                               placeholder="Confirm new password" required>
                        <button type="button" class="toggle-btn" onclick="togglePassword('confirm_password', 'toggleIcon2')">
                            <i class="fas fa-eye" id="toggleIcon2"></i>
                        </button>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-save"></i> Reset Password
                    </button>
                </form>
            <?php endif; ?>
        </div>
        
        <div class="auth-footer" style="padding: 1rem 2rem; background: var(--bg-primary); text-align: center;">
            <p>Remember your password? <a href="login.php">Login here</a></p>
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
</script>

<?php include 'includes/footer.php'; ?>
