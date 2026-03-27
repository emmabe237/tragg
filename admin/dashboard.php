<?php
/**
 * Admin Dashboard
 * Church Digital Library System
 */

require_once '../includes/db.php';
require_once '../includes/auth.php';

// Check if admin
if (!isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Admin Dashboard';

// Get stats
try {
    $totalResources = $pdo->query("SELECT COUNT(*) FROM resources")->fetch()['COUNT(*)'];
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetch()['COUNT(*)'];
    $totalDownloads = $pdo->query("SELECT SUM(download_count) FROM resources")->fetch()['SUM(download_count)'] ?? 0;
    $totalViews = $pdo->query("SELECT SUM(view_count) FROM resources")->fetch()['SUM(view_count)'] ?? 0;
    
    $recentResources = $pdo->query("
        SELECT r.*, c.name as category_name, u.name as uploader_name 
        FROM resources r 
        LEFT JOIN categories c ON r.category_id = c.id 
        LEFT JOIN users u ON r.uploaded_by = u.id 
        ORDER BY r.created_at DESC 
        LIMIT 5
    ")->fetchAll();
    
    $recentUsers = $pdo->query("
        SELECT * FROM users ORDER BY created_at DESC LIMIT 5
    ")->fetchAll();
    
    $recentActivity = $pdo->query("
        SELECT al.*, u.name as user_name 
        FROM activity_log al 
        LEFT JOIN users u ON al.user_id = u.id 
        ORDER BY al.created_at DESC 
        LIMIT 10
    ")->fetchAll();
    
    $resourcesByCategory = $pdo->query("
        SELECT c.name, COUNT(r.id) as count 
        FROM categories c 
        LEFT JOIN resources r ON c.id = r.category_id 
        GROUP BY c.id 
        ORDER BY count DESC
    ")->fetchAll();
} catch (PDOException $e) {
    $totalResources = 0;
    $totalUsers = 0;
    $totalDownloads = 0;
    $totalViews = 0;
    $recentResources = [];
    $recentUsers = [];
    $recentActivity = [];
    $resourcesByCategory = [];
}

// Handle resource deletion
if (isset($_POST['delete_resource'])) {
    $resourceId = (int)$_POST['resource_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM resources WHERE id = ?");
        $stmt->execute([$resourceId]);
        $success = "Resource deleted successfully";
    } catch (PDOException $e) {
        $error = "Failed to delete resource";
    }
}

include '../includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Admin Dashboard</h1>
    <a href="settings.php" class="btn btn-primary">
        <i class="fas fa-cog"></i> Site Settings
    </a>
    <div class="page-breadcrumb">
        <a href="../index.php">Home</a>
        <i class="fas fa-chevron-right"></i>
        <span>Dashboard</span>
    </div>
</div>

<div class="container">
    <!-- Stats Grid -->
    <div class="dashboard-grid">
        <div class="stat-card">
            <div class="stat-icon-box primary">
                <i class="fas fa-book-open"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($totalResources); ?></h3>
                <p>Total Resources</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon-box success">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($totalUsers); ?></h3>
                <p>Total Users</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon-box warning">
                <i class="fas fa-download"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($totalDownloads); ?></h3>
                <p>Total Downloads</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon-box info">
                <i class="fas fa-eye"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($totalViews); ?></h3>
                <p>Total Views</p>
            </div>
        </div>
    </div>
    
    <!-- Content Grid -->
    <div class="dashboard-grid" style="margin-top: 2rem;">
        <!-- Recent Resources -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-clock"></i> Recent Resources</h3>
                <a href="upload.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Add New
                </a>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (!empty($recentResources)): ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentResources as $resource): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($resource['title']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($resource['category_name'] ?? '-'); ?></td>
                                <td>
                                    <span class="resource-type-badge <?php echo $resource['file_type']; ?>">
                                        <?php echo ucfirst($resource['file_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d', strtotime($resource['created_at'])); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="../member/view.php?id=<?php echo $resource['id']; ?>" 
                                           class="btn btn-sm btn-outline" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <form method="POST" style="display:inline;" 
                                              onsubmit="return confirmDelete('Are you sure you want to delete this resource?');">
                                            <input type="hidden" name="resource_id" value="<?php echo $resource['id']; ?>">
                                            <button type="submit" name="delete_resource" class="btn btn-sm btn-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open"></i>
                    <p>No resources yet</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recent Users -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-users"></i> Recent Users</h3>
                <a href="users.php" class="btn btn-outline btn-sm">View All</a>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (!empty($recentUsers)): ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentUsers as $user): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div class="user-avatar-placeholder" style="width: 30px; height: 30px; font-size: 0.75rem;">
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
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <p>No users yet</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
