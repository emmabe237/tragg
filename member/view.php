<?php
/**
 * View Resource Page
 * Church Digital Library System
 */

require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require login to view resources
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$resourceId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get resource
try {
    $stmt = $pdo->prepare("
        SELECT r.*, c.name as category_name, u.name as uploader_name 
        FROM resources r 
        LEFT JOIN categories c ON r.category_id = c.id 
        LEFT JOIN users u ON r.uploaded_by = u.id 
        WHERE r.id = ?
    ");
    $stmt->execute([$resourceId]);
    $resource = $stmt->fetch();
    
    if (!$resource) {
        header('Location: library.php');
        exit;
    }
    
    // Update view count
    $stmt = $pdo->prepare("UPDATE resources SET view_count = view_count + 1 WHERE id = ?");
    $stmt->execute([$resourceId]);
    
    // Get comments
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as user_name, u.avatar 
        FROM comments c 
        LEFT JOIN users u ON c.user_id = u.id 
        WHERE c.resource_id = ? 
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$resourceId]);
    $comments = $stmt->fetchAll();
    
    // Check if bookmarked (if logged in)
    $isBookmarked = false;
    if (isLoggedIn()) {
        $stmt = $pdo->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND resource_id = ?");
        $stmt->execute([$_SESSION['user_id'], $resourceId]);
        $isBookmarked = $stmt->fetch() !== false;
    }
    
    // Get related resources
    $stmt = $pdo->prepare("
        SELECT r.*, c.name as category_name 
        FROM resources r 
        LEFT JOIN categories c ON r.category_id = c.id 
        WHERE r.category_id = ? AND r.id != ? 
        ORDER BY r.created_at DESC 
        LIMIT 4
    ");
    $stmt->execute([$resource['category_id'], $resourceId]);
    $relatedResources = $stmt->fetchAll();
    
} catch (PDOException $e) {
    header('Location: library.php');
    exit;
}

$pageTitle = htmlspecialchars($resource['title']);

// Handle new comment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment']) && isLoggedIn()) {
    $comment = sanitize($_POST['comment'] ?? '');
    
    if (!empty($comment)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO comments (resource_id, user_id, comment) VALUES (?, ?, ?)");
            $stmt->execute([$resourceId, $_SESSION['user_id'], $comment]);
            
            // Refresh page to show new comment
            header("Location: view.php?id=$resourceId");
            exit;
        } catch (PDOException $e) {
            $commentError = "Failed to add comment";
        }
    }
}

include '../includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title"><?php echo htmlspecialchars($resource['title']); ?></h1>
    <div class="page-breadcrumb">
        <a href="../index.php">Home</a>
        <i class="fas fa-chevron-right"></i>
        <a href="library.php">Library</a>
        <i class="fas fa-chevron-right"></i>
        <span><?php echo htmlspecialchars($resource['category_name'] ?? 'Uncategorized'); ?></span>
    </div>
</div>

<div class="container">
    <div class="dashboard-grid">
        <!-- Main Content -->
        <div style="grid-column: span 2;">
            <!-- Media Player / Preview -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-body">
                    <?php if ($resource['file_type'] === 'video' || $resource['file_type'] === 'link'): ?>
                        <?php 
                        // YouTube embed
                        $videoId = '';
                        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $resource['file_path'], $matches)) {
                            $videoId = $matches[1];
                        }
                        ?>
                        <?php if ($videoId): ?>
                        <div class="video-player" style="position: relative; padding-bottom: 56.25%; height: 0; border-radius: var(--radius); overflow: hidden;">
                            <iframe style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;" 
                                    src="https://www.youtube.com/embed/<?php echo $videoId; ?>" 
                                    frameborder="0" allowfullscreen></iframe>
                        </div>
                        <?php else: ?>
                        <!-- HTML5 Video Player for uploaded videos -->
                        <div class="video-player" style="position: relative; padding-bottom: 56.25%; height: 0; border-radius: var(--radius); overflow: hidden; background: #000;">
                            <video controls style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;" poster="">
                                <source src="../uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" 
                                        type="<?php echo htmlspecialchars($resource['mime_type'] ?? 'video/mp4'); ?>">
                                Your browser does not support the video element.
                            </video>
                        </div>
                        <div style="margin-top: 1rem; display: flex; gap: 1rem; justify-content: center;">
                            <a href="../uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" class="btn btn-outline" download>
                                <i class="fas fa-download"></i> Download Video
                            </a>
                        </div>
                        <?php endif; ?>
                        
                    <?php elseif ($resource['file_type'] === 'audio'): ?>
                        <div class="audio-player" style="padding: 2rem; background: var(--bg-primary); border-radius: var(--radius);">
                            <audio controls style="width: 100%;">
                                <source src="../uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" 
                                        type="<?php echo htmlspecialchars($resource['mime_type'] ?? 'audio/mpeg'); ?>">
                                Your browser does not support the audio element.
                            </audio>
                            <div style="margin-top: 1rem; display: flex; gap: 1rem; justify-content: center;">
                                <a href="../uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" class="btn btn-outline" download>
                                    <i class="fas fa-download"></i> Download Audio
                                </a>
                            </div>
                        </div>
                        
                    <?php elseif ($resource['file_type'] === 'image'): ?>
                        <div class="image-preview" style="position: relative;">
                            <img src="../uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" 
                                 alt="<?php echo htmlspecialchars($resource['title']); ?>"
                                 style="max-width: 100%; max-height: 500px; border-radius: var(--radius); cursor: pointer;"
                                 onclick="openModal('imageModal')">
                            <div style="margin-top: 1rem; display: flex; gap: 1rem; justify-content: center;">
                                <button class="btn btn-primary" onclick="openModal('imageModal')">
                                    <i class="fas fa-expand"></i> Fullscreen
                                </button>
                                <a href="../uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" class="btn btn-outline" download>
                                    <i class="fas fa-download"></i> Download
                                </a>
                            </div>
                        </div>
                        
                        <!-- Image Modal -->
                        <div class="modal" id="imageModal">
                            <div class="modal-content" style="max-width: 95%; max-height: 95vh; background: transparent; box-shadow: none;">
                                <button class="modal-close" onclick="closeModal('imageModal')" style="background: rgba(0,0,0,0.5);">
                                    <i class="fas fa-times"></i>
                                </button>
                                <img src="../uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($resource['title']); ?>"
                                     style="max-width: 100%; max-height: 90vh; object-fit: contain; display: block; margin: 0 auto; border-radius: 4px;">
                            </div>
                        </div>
                        
                    <?php else: ?>
                        <!-- Document Preview -->
                        <?php 
                        // Determine document icon and color based on file type
                        $ext = pathinfo($resource['file_path'], PATHINFO_EXTENSION);
                        $docIcon = 'file-alt';
                        $docColor = 'var(--primary)';
                        $docLabel = 'Document';
                        
                        if (in_array($ext, ['pdf'])) { 
                            $docIcon = 'file-pdf'; 
                            $docColor = '#dc3545';
                            $docLabel = 'PDF Document';
                        }
                        elseif (in_array($ext, ['doc', 'docx'])) { 
                            $docIcon = 'file-word'; 
                            $docColor = '#2d9cdb';
                            $docLabel = 'Word Document';
                        }
                        elseif (in_array($ext, ['xls', 'xlsx'])) { 
                            $docIcon = 'file-excel'; 
                            $docColor = '#27ae60';
                            $docLabel = 'Excel Spreadsheet';
                        }
                        elseif (in_array($ext, ['ppt', 'pptx'])) { 
                            $docIcon = 'file-powerpoint'; 
                            $docColor = '#e74c3c';
                            $docLabel = 'PowerPoint Presentation';
                        }
                        ?>
                        <div class="document-preview">
                            <div style="background: var(--bg-primary); padding: 2rem; text-align: center; border-radius: var(--radius); margin-bottom: 1rem;">
                                <i class="fas fa-<?php echo $docIcon; ?>" style="font-size: 4rem; color: <?php echo $docColor; ?>;"></i>
                                <h3 style="margin: 1rem 0;"><?php echo htmlspecialchars($resource['title']); ?></h3>
                                <p style="color: var(--text-secondary);"><?php echo $docLabel; ?></p>
                            </div>
                            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                                <?php if ($ext === 'pdf'): ?>
                                <button class="btn btn-primary" onclick="openModal('pdfModal')">
                                    <i class="fas fa-eye"></i> View Document
                                </button>
                                <?php else: ?>
                                <div class="alert alert-info" style="text-align: center; flex: 1 1 100%;">
                                    <i class="fas fa-info-circle"></i> Preview not available for this file type. Please download to view.
                                </div>
                                <?php endif; ?>
                                <a href="../uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" class="btn btn-outline" download>
                                    <i class="fas fa-download"></i> Download
                                </a>
                            </div>
                        </div>
                        
                        <!-- PDF Modal -->
                        <?php if ($ext === 'pdf'): ?>
                        <div class="modal" id="pdfModal">
                            <div class="modal-content" style="width: 90%; max-width: 900px; height: 90vh; display: flex; flex-direction: column;">
                                <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center;">
                                    <h3 class="modal-title"><?php echo htmlspecialchars($resource['title']); ?></h3>
                                    <button class="modal-close" onclick="closeModal('pdfModal')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <div class="modal-body" style="flex: 1; padding: 0; background: #f5f5f5;">
                                    <iframe src="../uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" 
                                            style="width: 100%; height: 100%; border: none;"
                                            title="<?php echo htmlspecialchars($resource['title']); ?>">
                                    </iframe>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Resource Info -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-body">
                    <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <span class="resource-category"><?php echo htmlspecialchars($resource['category_name'] ?? 'Uncategorized'); ?></span>
                            <h2 style="margin-top: 0.5rem;"><?php echo htmlspecialchars($resource['title']); ?></h2>
                            <p style="color: var(--text-secondary);">
                                Uploaded by <?php echo htmlspecialchars($resource['uploader_name'] ?? 'Unknown'); ?> 
                                on <?php echo date('F j, Y', strtotime($resource['created_at'])); ?>
                            </p>
                        </div>
                        
                        <div style="display: flex; gap: 0.5rem;">
                            <?php if (isLoggedIn()): ?>
                            <button class="bookmark-btn <?php echo $isBookmarked ? 'active' : ''; ?>" 
                                    data-id="<?php echo $resourceId; ?>">
                                <i class="<?php echo $isBookmarked ? 'fas' : 'far'; ?> fa-bookmark"></i>
                            </button>
                            <?php endif; ?>
                            
                            <?php if ($resource['allow_download'] && $resource['file_type'] !== 'link'): ?>
                            <a href="download.php?id=<?php echo $resourceId; ?>" 
                               class="btn btn-primary" 
                               onclick="trackDownload(<?php echo $resourceId; ?>);">
                                <i class="fas fa-download"></i> Download
                            </a>
                            <?php endif; ?>
                            
                            <?php if ($resource['file_type'] === 'link'): ?>
                            <a href="<?php echo htmlspecialchars($resource['file_path']); ?>" 
                               target="_blank" class="btn btn-primary">
                                <i class="fas fa-external-link-alt"></i> Open Link
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if ($resource['description']): ?>
                    <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--border-color);">
                        <h4>Description</h4>
                        <p><?php echo nl2br(htmlspecialchars($resource['description'])); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div style="margin-top: 1.5rem; display: flex; gap: 2rem; color: var(--text-secondary); font-size: 0.875rem;">
                        <span><i class="fas fa-eye"></i> <?php echo $resource['view_count']; ?> views</span>
                        <span><i class="fas fa-download"></i> <?php echo $resource['download_count']; ?> downloads</span>
                    </div>
                </div>
            </div>
            
            <!-- Comments Section -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-comments"></i> Comments (<?php echo count($comments); ?>)</h3>
                </div>
                <div class="card-body">
                    <?php if (isLoggedIn()): ?>
                    <form method="POST" style="margin-bottom: 2rem;">
                        <div class="form-group">
                            <textarea name="comment" class="form-control" 
                                      placeholder="Write a comment..." rows="3" required></textarea>
                        </div>
                        <button type="submit" name="add_comment" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Post Comment
                        </button>
                    </form>
                    <?php else: ?>
                    <div style="padding: 1rem; background: var(--bg-primary); border-radius: var(--radius); margin-bottom: 2rem; text-align: center;">
                        <p>Please <a href="../login.php">login</a> to post a comment</p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($comments)): ?>
                    <div class="comments-section">
                        <?php foreach ($comments as $comment): ?>
                        <div class="comment">
                            <div class="comment-avatar">
                                <?php if ($comment['avatar']): ?>
                                <img src="../uploads/avatars/<?php echo htmlspecialchars($comment['avatar']); ?>" 
                                     alt="<?php echo htmlspecialchars($comment['user_name']); ?>">
                                <?php else: ?>
                                <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: var(--primary); color: white; font-weight: 600;">
                                    <?php echo strtoupper(substr($comment['user_name'], 0, 1)); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="comment-body">
                                <div class="comment-header">
                                    <span class="comment-author"><?php echo htmlspecialchars($comment['user_name']); ?></span>
                                    <span class="comment-date"><?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?></span>
                                </div>
                                <p class="comment-text"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state" style="padding: 2rem;">
                        <i class="fas fa-comments" style="font-size: 2rem; color: var(--text-light);"></i>
                        <p style="color: var(--text-secondary);">No comments yet. Be the first to comment!</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div>
            <!-- Stats -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-header">
                    <h3 class="card-title">Statistics</h3>
                </div>
                <div class="card-body">
                    <div style="display: grid; gap: 1rem;">
                        <div style="display: flex; justify-content: space-between; color: var(--text-primary);">
                            <span><i class="fas fa-eye"></i> Views</span>
                            <strong><?php echo number_format($resource['view_count']); ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; color: var(--text-primary);">
                            <span><i class="fas fa-download"></i> Downloads</span>
                            <strong><?php echo number_format($resource['download_count']); ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; color: var(--text-primary);">
                            <span><i class="fas fa-calendar"></i> Uploaded</span>
                            <strong><?php echo date('M d, Y', strtotime($resource['created_at'])); ?></strong>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Related Resources -->
            <?php if (!empty($relatedResources)): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Related Resources</h3>
                </div>
                <div class="card-body" style="padding: 0;">
                    <div style="display: flex; flex-direction: column;">
                        <?php foreach ($relatedResources as $related): ?>
                        <a href="view.php?id=<?php echo $related['id']; ?>" 
                           style="display: flex; gap: 1rem; padding: 1rem; border-bottom: 1px solid var(--border-color); transition: var(--transition);">
                            <div style="width: 60px; height: 60px; border-radius: var(--radius); overflow: hidden; flex-shrink: 0; background: var(--bg-primary); display: flex; align-items: center; justify-content: center;">
                                <?php if ($related['file_type'] === 'image'): ?>
                                <img src="../uploads/<?php echo htmlspecialchars($related['file_path']); ?>" 
                                     style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                <i class="fas fa-<?php 
                                    echo $related['file_type'] === 'video' ? 'video' : 
                                        ($related['file_type'] === 'audio' ? 'music' : 
                                        ($related['file_type'] === 'link' ? 'link' : 'file')); ?>" 
                                   style="color: var(--primary);"></i>
                                <?php endif; ?>
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <h5 style="margin: 0; font-size: 0.875rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--text-primary);">
                                    <?php echo htmlspecialchars($related['title']); ?>
                                </h5>
                                <span style="font-size: 0.75rem; color: var(--text-light);">
                                    <i class="fas fa-eye"></i> <?php echo $related['view_count']; ?>
                                </span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
