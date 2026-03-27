<?php
/**
 * Users Management Page
 * Church Digital Library System
 */

require_once '../includes/db.php';
require_once '../includes/auth.php';

// Check if admin
if (!isAdmin()) {
    header('Location: ../index.php');
    exit;
}

$pageTitle = 'Users Management';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_user'])) {
        $userId = (int)$_POST['user_id'];
        
        // Don't allow self-delete
        if ($userId !== $_SESSION['user_id']) {
            try {
                // First delete related records manually to ensure it works
                $stmt = $pdo->prepare("DELETE FROM bookmarks WHERE user_id = ?");
                $stmt->execute([$userId]);
                
                $stmt = $pdo->prepare("DELETE FROM comments WHERE user_id = ?");
                $stmt->execute([$userId]);
                
                $stmt = $pdo->prepare("DELETE FROM resources WHERE uploaded_by = ?");
                $stmt->execute([$userId]);
                
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                
                $_SESSION['success'] = "User deleted successfully";
                header("Location: users.php");
                exit;
            } catch (PDOException $e) {
                $_SESSION['error'] = "Failed to delete user: " . $e->getMessage();
                header("Location: users.php");
                exit;
            }
        } else {
            $_SESSION['error'] = "You cannot delete your own account";
            header("Location: users.php");
            exit;
        }
    } elseif (isset($_POST['toggle_role'])) {
        $userId = (int)$_POST['user_id'];
        
        // Don't allow changing own role
        if ($userId !== $_SESSION['user_id']) {
            try {
                $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
                
                $newRole = $user['role'] === 'admin' ? 'user' : 'admin';
                $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                $stmt->execute([$newRole, $userId]);
                $_SESSION['success'] = "User role updated successfully";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Failed to update user role";
            }
            header("Location: users.php");
            exit;
        } else {
            $_SESSION['error'] = "You cannot change your own role";
            header("Location: users.php");
            exit;
        }
    }
}

// Get all users with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

try {
    $countStmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $totalUsers = $countStmt->fetch()['count'];
    $totalPages = ceil($totalUsers / $limit);
} catch (PDOException $e) {
    $totalUsers = 0;
    $totalPages = 0;
}

try {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
}

include '../includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Users Management</h1>
    <div class="page-breadcrumb">
        <a href="../index.php">Home</a>
        <i class="fas fa-chevron-right"></i>
        <span>Users</span>
    </div>
</div>

<div class="container">
    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-users"></i> All Users (<?php echo $totalUsers; ?>)</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (!empty($users)): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <div class="user-avatar-placeholder" style="width: 32px; height: 32px; font-size: 0.75rem;">
                                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                    </div>
                                    <?php echo htmlspecialchars($user['name']); ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <span style="padding: 0.25rem 0.75rem; border-radius: var(--radius-sm); 
                                      background: <?php echo $user['role'] === 'admin' ? 'var(--primary)' : 'var(--success)'; ?>; 
                                      color: white; font-size: 0.75rem;">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <div style="display: flex; gap: 0.5rem;">
                                    <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" name="toggle_role" class="btn btn-sm btn-outline" 
                                                title="<?php echo $user['role'] === 'admin' ? 'Demote to User' : 'Promote to Admin'; ?>">
                                            <i class="fas fa-<?php echo $user['role'] === 'admin' ? 'arrow-down' : 'arrow-up'; ?>"></i>
                                        </button>
                                    </form>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" name="delete_user" value="1" class="btn btn-sm btn-danger" title="Delete User">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <span style="color: var(--text-light); font-size: 0.75rem;">You</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <h3>No users found</h3>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination" style="margin-top: 2rem; justify-content: center;">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?>">
            <i class="fas fa-chevron-left"></i> Previous
        </a>
        <?php endif; ?>
        
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 1 && $i <= $page + 1)): ?>
            <a href="?page=<?php echo $i; ?>" <?php echo $i == $page ? 'class="active"' : ''; ?>>
                <?php echo $i; ?>
            </a>
            <?php elseif ($i == $page - 2 || $i == $page + 2): ?>
            <span>...</span>
            <?php endif; ?>
        <?php endfor; ?>
        
        <?php if ($page < $totalPages): ?>
        <a href="?page=<?php echo $page + 1; ?>">
            Next <i class="fas fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
