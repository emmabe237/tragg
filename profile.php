<?php
/**
 * Profile Page
 * Church Digital Library System
 */

require_once 'includes/db.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$pageTitle = 'My Profile';

// Get user stats
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bookmarks WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $bookmarkCount = $stmt->fetch()['count'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM comments WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $commentCount = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $bookmarkCount = 0;
    $commentCount = 0;
}

$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name'] ?? '');
    
    if (empty($name)) {
        $error = 'Name cannot be empty';
    } else {
        $result = updateProfile($_SESSION['user_id'], $name);
        
        if ($result['success']) {
            $success = 'Profile updated successfully';
        } else {
            $error = $result['message'];
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($currentPassword) || empty($newPassword)) {
        $error = 'Please fill in all password fields';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New passwords do not match';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $result = changePassword($_SESSION['user_id'], $currentPassword, $newPassword);
        
        if ($result['success']) {
            $success = 'Password changed successfully';
        } else {
            $error = $result['message'];
        }
    }
}

include 'includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">My Profile</h1>
    <div class="page-breadcrumb">
        <a href="index.php">Home</a>
        <i class="fas fa-chevron-right"></i>
        <span>Profile</span>
    </div>
</div>

<div class="container">
    <!-- Profile Header -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="profile-header">
            <div class="profile-avatar">
                <?php if (isset($_SESSION['avatar']) && $_SESSION['avatar']): ?>
                <img src="uploads/avatars/<?php echo $_SESSION['avatar']; ?>" alt="Profile">
                <?php else: ?>
                <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: var(--primary); color: white; font-size: 3rem; font-weight: 600;">
                    <?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?>
                </div>
                <?php endif; ?>
            </div>
            <h2 class="profile-name"><?php echo htmlspecialchars($_SESSION['name']); ?></h2>
            <p class="profile-email"><?php echo htmlspecialchars($_SESSION['email']); ?></p>
            <div class="profile-stats">
                <div class="profile-stat">
                    <div class="profile-stat-value"><?php echo $bookmarkCount; ?></div>
                    <div class="profile-stat-label">Bookmarks</div>
                </div>
                <div class="profile-stat">
                    <div class="profile-stat-value"><?php echo $commentCount; ?></div>
                    <div class="profile-stat-label">Comments</div>
                </div>
                <div class="profile-stat">
                    <div class="profile-stat-value"><?php echo ucfirst($_SESSION['role']); ?></div>
                    <div class="profile-stat-label">Role</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="dashboard-grid">
        <!-- Update Profile -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-user"></i> Update Profile</h3>
            </div>
            <div class="card-body">
                <?php if ($success && isset($_POST['update_profile'])): ?>
                    <div class="form-success" style="margin-bottom: 1.5rem;">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error && isset($_POST['update_profile'])): ?>
                    <div class="form-error" style="margin-bottom: 1.5rem;">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" id="name" name="name" class="form-control" 
                               value="<?php echo htmlspecialchars($_SESSION['name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" class="form-control" 
                               value="<?php echo htmlspecialchars($_SESSION['email']); ?>" disabled>
                        <small style="color: var(--text-light);">Email cannot be changed</small>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Change Password -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-lock"></i> Change Password</h3>
            </div>
            <div class="card-body">
                <?php if ($success && isset($_POST['change_password'])): ?>
                    <div class="form-success" style="margin-bottom: 1.5rem;">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error && isset($_POST['change_password'])): ?>
                    <div class="form-error" style="margin-bottom: 1.5rem;">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" 
                               required minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-primary">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
