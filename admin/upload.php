<?php
/**
 * Admin Upload Page
 * Church Digital Library System
 */

require_once '../includes/db.php';
require_once '../includes/auth.php';

// Check if admin
if (!isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Upload Resource';

// Get categories
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

$success = '';
$error = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_type'])) {
    $uploadType = $_POST['upload_type'];
    
    if ($uploadType === 'file') {
        // File upload
        $title = sanitize($_POST['title'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $allowDownload = isset($_POST['allow_download']) ? 1 : 0;
        $fileType = $_POST['file_type'] ?? 'document';
        
        if (empty($title)) {
            $error = 'Please enter a title';
        } elseif (!isset($_FILES['files']) || empty($_FILES['files']['name'][0])) {
            $error = 'Please select at least one file to upload';
        } else {
            // Handle multiple file uploads
            $files = $_FILES['files'];
            $uploadedCount = 0;
            $uploadedTitles = [];
            
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $files['name'][$i],
                        'type' => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error' => $files['error'][$i],
                        'size' => $files['size'][$i]
                    ];
                    
                    // Use the main title for first file, generate titles for others
                    $fileTitle = ($i === 0) ? $title : $title . ' (' . ($i + 1) . ')';
                    
                    $result = uploadFile($file, $fileType);
                    
                    if ($result['success']) {
                        try {
                            $stmt = $pdo->prepare("
                                INSERT INTO resources (title, description, file_path, file_type, file_size, mime_type, category_id, uploaded_by, is_featured, allow_download)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([
                                $fileTitle,
                                $description,
                                $result['filename'],
                                $fileType,
                                $result['size'],
                                $file['type'],
                                $categoryId,
                                $_SESSION['user_id'],
                                ($i === 0) ? $isFeatured : 0,
                                $allowDownload
                            ]);
                            
                            $uploadedCount++;
                            $uploadedTitles[] = $fileTitle;
                        } catch (PDOException $e) {
                            $error = 'Failed to save file to database';
                            break;
                        }
                    } else {
                        $error = 'Failed to upload: ' . $file['name'];
                        break;
                    }
                }
            }
            
            if ($uploadedCount > 0) {
                $success = $uploadedCount === 1 ? 'File uploaded successfully!' : $uploadedCount . ' files uploaded successfully!';
                logActivity('upload', 'Uploaded ' . $uploadedCount . ' files: ' . implode(', ', $uploadedTitles));
            }
        }
    } elseif ($uploadType === 'link') {
        // Link (YouTube, etc.)
        $title = sanitize($_POST['title'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $allowDownload = isset($_POST['allow_download']) ? 1 : 0;
        $linkUrl = sanitize($_POST['link_url'] ?? '');
        
        if (empty($title)) {
            $error = 'Please enter a title';
        } elseif (empty($linkUrl)) {
            $error = 'Please enter a URL';
        } else {
            try {
                // Extract video ID for thumbnail (YouTube)
                $videoId = '';
                if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $linkUrl, $matches)) {
                    $videoId = $matches[1];
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO resources (title, description, file_path, file_type, category_id, uploaded_by, is_featured, allow_download)
                    VALUES (?, ?, ?, 'link', ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $title,
                    $description,
                    $linkUrl,
                    $categoryId,
                    $_SESSION['user_id'],
                    0,
                    $allowDownload
                ]);
                
                $success = 'Link added successfully!';
                logActivity('upload', 'Added link: ' . $title);
            } catch (PDOException $e) {
                $error = 'Failed to save link';
            }
        }
    }
}

$extraCSS = '<style>
.upload-container {
    max-width: 900px;
    margin: 0 auto;
}
.upload-type-tabs {
    display: flex;
    gap: 1rem;
    margin-bottom: 2rem;
}
/* Tablet and iPad */
@media only screen and (min-width: 768px) and (max-width: 1024px) {
    .upload-type-tabs {
        gap: 0.75rem;
    }
    .upload-type-tab {
        padding: 1.25rem;
    }
    .upload-type-tab i {
        font-size: 1.75rem;
    }
}
/* Mobile */
@media (max-width: 767px) {
    .upload-type-tabs {
        flex-direction: column;
        gap: 0.75rem;
    }
    .upload-type-tab {
        padding: 1rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        text-align: left;
    }
    .upload-type-tab i {
        font-size: 1.5rem;
        margin-bottom: 0;
        flex-shrink: 0;
    }
    .upload-type-tab h4 {
        margin-bottom: 0.125rem;
        font-size: 1rem;
    }
    .upload-type-tab p {
        font-size: 0.8125rem;
        display: none;
    }
}
.upload-type-tab {
    flex: 1;
    padding: 1.5rem;
    background: var(--bg-card);
    border: 2px solid var(--border-color);
    border-radius: var(--radius-lg);
    text-align: center;
    cursor: pointer;
    transition: var(--transition);
}
.upload-type-tab:hover {
    border-color: var(--primary);
}
.upload-type-tab.active {
    border-color: var(--primary);
    background: rgba(74, 20, 140, 0.1);
}
.upload-type-tab i {
    font-size: 2rem;
    color: var(--primary);
    margin-bottom: 0.5rem;
}
.upload-type-tab h4 {
    margin-bottom: 0.25rem;
}
.upload-type-tab p {
    font-size: 0.875rem;
    color: var(--text-secondary);
    margin-bottom: 0;
}
.upload-form {
    display: none;
}
.upload-form.active {
    display: block;
    animation: fadeIn 0.3s ease;
}
.file-type-selector {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}
.file-type-btn {
    padding: 0.5rem 1rem;
    background: var(--bg-primary);
    border: 2px solid var(--border-color);
    border-radius: var(--radius);
    cursor: pointer;
    transition: var(--transition);
}
.file-type-btn:hover {
    border-color: var(--primary);
}
.file-type-btn.active {
    border-color: var(--primary);
    background: var(--primary);
    color: white;
}
</style>';

include '../includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Upload Resource</h1>
    <div class="page-breadcrumb">
        <a href="../index.php">Home</a>
        <i class="fas fa-chevron-right"></i>
        <a href="dashboard.php">Dashboard</a>
        <i class="fas fa-chevron-right"></i>
        <span>Upload</span>
    </div>
</div>

<div class="container">
    <div class="upload-container">
        <?php if ($success): ?>
            <div class="form-success" style="margin-bottom: 2rem;">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="form-error" style="margin-bottom: 2rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Upload Type Selection -->
        <div class="upload-type-tabs">
            <div class="upload-type-tab active" data-type="file">
                <i class="fas fa-cloud-upload-alt"></i>
                <h4>Upload File</h4>
                <p>Upload documents, videos, images, or audio files</p>
            </div>
            <div class="upload-type-tab" data-type="link">
                <i class="fas fa-link"></i>
                <h4>Add Link</h4>
                <p>Add YouTube or external video links</p>
            </div>
        </div>
        
        <!-- File Upload Form -->
        <div class="card upload-form active" id="fileUploadForm">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-cloud-upload-alt"></i> Upload File</h3>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="fileForm">
                    <input type="hidden" name="upload_type" value="file">
                    
                    <div class="form-group">
                        <label class="form-label">File Type</label>
                        <div class="file-type-selector">
                            <button type="button" class="file-type-btn active" data-type="document">
                                <i class="fas fa-file-pdf"></i> Document
                            </button>
                            <button type="button" class="file-type-btn" data-type="video">
                                <i class="fas fa-video"></i> Video
                            </button>
                            <button type="button" class="file-type-btn" data-type="image">
                                <i class="fas fa-image"></i> Image
                            </button>
                            <button type="button" class="file-type-btn" data-type="audio">
                                <i class="fas fa-music"></i> Audio
                            </button>
                        </div>
                        <input type="hidden" name="file_type" id="fileType" value="document">
                    </div>
                    
                    <div class="form-group">
                        <label for="title" class="form-label">Title *</label>
                        <input type="text" id="title" name="title" class="form-control" 
                               placeholder="Enter resource title" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description" class="form-label">Description</label>
                        <textarea id="description" name="description" class="form-control" 
                                  placeholder="Enter resource description" rows="4"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="category_id" class="form-label">Category</label>
                        <select id="category_id" name="category_id" class="form-control">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="file" class="form-label">File *</label>
                        <div class="upload-area" id="uploadArea">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <h4>Drag & drop files here</h4>
                            <p>or click to browse (multiple files allowed)</p>
                            <input type="file" id="file" name="files[]" multiple style="display: none;" 
                                   accept=".pdf,.doc,.docx,.txt,.mp4,.webm,.ogg,.jpg,.jpeg,.png,.gif,.webp,.mp3,.wav">
                        </div>
                        <div class="upload-preview" id="filePreview"></div>
                    </div>
                    
                    <div class="form-group" style="display: flex; gap: 2rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" name="allow_download" value="1" checked> 
                            <strong>Allow Download</strong>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-upload"></i> Upload Resource
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Link Upload Form -->
        <div class="card upload-form" id="linkUploadForm">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-link"></i> Add Link</h3>
            </div>
            <div class="card-body">
                <form method="POST" id="linkForm">
                    <input type="hidden" name="upload_type" value="link">
                    
                    <div class="form-group">
                        <label for="link_title" class="form-label">Title *</label>
                        <input type="text" id="link_title" name="title" class="form-control" 
                               placeholder="Enter resource title" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="link_url" class="form-label">Video URL *</label>
                        <input type="url" id="link_url" name="link_url" class="form-control" 
                               placeholder="Enter YouTube or video URL" required>
                        <small style="color: var(--text-light);">Supports YouTube, Vimeo, and other video platforms</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="link_description" class="form-label">Description</label>
                        <textarea id="link_description" name="description" class="form-control" 
                                  placeholder="Enter resource description" rows="4"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="link_category" class="form-label">Category</label>
                        <select id="link_category" name="category_id" class="form-control">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="display: flex; gap: 2rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" name="allow_download" value="1" checked> 
                            <strong>Allow Download</strong>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-plus"></i> Add Link
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab switching
    const tabs = document.querySelectorAll('.upload-type-tab');
    const forms = document.querySelectorAll('.upload-form');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const type = this.dataset.type;
            
            tabs.forEach(t => t.classList.remove('active'));
            forms.forEach(f => f.classList.remove('active'));
            
            this.classList.add('active');
            document.getElementById(type + 'UploadForm').classList.add('active');
        });
    });
    
    // File type selector
    const fileTypeBtns = document.querySelectorAll('.file-type-btn');
    const fileTypeInput = document.getElementById('fileType');
    
    fileTypeBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            fileTypeBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            fileTypeInput.value = this.dataset.type;
            
            // Update file accept attribute
            const acceptMap = {
                'document': '.pdf,.doc,.docx,.txt',
                'video': '.mp4,.webm,.ogg',
                'image': '.jpg,.jpeg,.png,.gif,.webp',
                'audio': '.mp3,.wav,.ogg'
            };
            document.getElementById('file').accept = acceptMap[this.dataset.type];
        });
    });
    
    // File upload area
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('file');
    const preview = document.getElementById('filePreview');
    
    if (uploadArea && fileInput) {
        uploadArea.addEventListener('click', () => fileInput.click());
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                updatePreview();
            }
        });
        
        fileInput.addEventListener('change', updatePreview);
        
        function updatePreview() {
            if (!fileInput.files.length) return;
            
            preview.innerHTML = '';
            
            // Show all selected files
            for (let i = 0; i < fileInput.files.length; i++) {
                const file = fileInput.files[i];
                
                const item = document.createElement('div');
                item.className = 'upload-preview-item';
                
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        item.innerHTML = `<img src="${e.target.result}" alt="${file.name}">`;
                    };
                    reader.readAsDataURL(file);
                } else {
                    item.innerHTML = `
                        <div style="display:flex;align-items:center;justify-content:center;height:100%;background:var(--bg-primary);flex-direction:column;gap:0.5rem;">
                            <i class="fas fa-file" style="font-size:2rem;color:var(--primary);"></i>
                            <span style="font-size:0.75rem;text-align:center;word-break:break-all;">${file.name}</span>
                        </div>
                    `;
                }
                
                preview.appendChild(item);
            }
            
            // Update the upload area text
            const fileCount = fileInput.files.length;
            uploadArea.querySelector('h4').textContent = fileCount + ' file' + (fileCount > 1 ? 's' : '') + ' selected';
            
            // Calculate total size
            let totalSize = 0;
            for (let i = 0; i < fileInput.files.length; i++) {
                totalSize += fileInput.files[i].size;
            }
            uploadArea.querySelector('p').textContent = formatFileSize(totalSize);
        }
    }
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }
});
</script>

<?php include '../includes/footer.php'; ?>
