<?php
/**
 * Site Settings Page
 * Admin can change logo and background image
 */

require_once '../includes/db.php';
require_once '../includes/auth.php';

// Check if user is admin
if (!isAdmin()) {
    header('Location: ../index.php');
    exit;
}

$pageTitle = 'Site Settings';
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Upload logo
    if (isset($_POST['upload_logo']) && isset($_FILES['logo_file'])) {
        $result = uploadSiteImage($_FILES['logo_file'], 'logo');
        if ($result['success']) {
            updateSetting('site_logo', $result['filename']);
            $success = 'Logo updated successfully!';
            logActivity('Update Logo', 'Admin updated site logo');
        } else {
            $error = $result['message'];
        }
    }
    
    // Upload second logo
    if (isset($_POST['upload_logo2']) && isset($_FILES['logo_file2'])) {
        $result = uploadSiteImage($_FILES['logo_file2'], 'logo2');
        if ($result['success']) {
            updateSetting('site_logo2', $result['filename']);
            $success = 'Second logo updated successfully!';
            logActivity('Update Logo 2', 'Admin updated second logo');
        } else {
            $error = $result['message'];
        }
    }
    
    // Remove second logo
    if (isset($_POST['remove_logo2'])) {
        updateSetting('site_logo2', '');
        $success = 'Second logo removed!';
    }
    
    // Upload slider images
    if (isset($_POST['upload_slider']) && isset($_FILES['slider_files'])) {
        $files = $_FILES['slider_files'];
        $sliderImages = [];
        
        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $tmpFile = ['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
                $result = uploadSiteImage($tmpFile, 'slider_' . time() . '_' . $i);
                if ($result['success']) {
                    $sliderImages[] = $result['filename'];
                }
            }
        }
        
        if (!empty($sliderImages)) {
            $existing = getSetting('slider_images', '');
            $existingArray = $existing ? explode(',', $existing) : [];
            $allImages = array_merge($existingArray, $sliderImages);
            updateSetting('slider_images', implode(',', $allImages));
            $success = 'Slider images uploaded successfully!';
        }
    }
    
    // Remove slider image
    if (isset($_POST['remove_slider_image'])) {
        $removeImage = $_POST['remove_slider_image'];
        $existing = getSetting('slider_images', '');
        $existingArray = $existing ? explode(',', $existing) : [];
        $existingArray = array_diff($existingArray, [$removeImage]);
        updateSetting('slider_images', implode(',', $existingArray));
        $success = 'Slider image removed!';
    }
    
    // Upload background
    if (isset($_POST['upload_background']) && isset($_FILES['background_file'])) {
        $result = uploadSiteImage($_FILES['background_file'], 'background');
        if ($result['success']) {
            updateSetting('site_background', $result['filename']);
            $success = 'Background image updated successfully!';
            logActivity('Update Background', 'Admin updated site background');
        } else {
            $error = $result['message'];
        }
    }
    
    // Remove background
    if (isset($_POST['remove_background'])) {
        updateSetting('site_background', '');
        $success = 'Background image removed!';
        logActivity('Remove Background', 'Admin removed site background');
    }
    
    // Add new category
    if (isset($_POST['add_category'])) {
        $catName = sanitize($_POST['category_name'] ?? '');
        $catDesc = sanitize($_POST['category_description'] ?? '');
        $catIcon = sanitize($_POST['category_icon'] ?? 'folder');
        
        if (empty($catName)) {
            $error = 'Category name is required';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO categories (name, description, icon) VALUES (?, ?, ?)");
                $stmt->execute([$catName, $catDesc, $catIcon]);
                $success = 'Category added successfully!';
                logActivity('Add Category', 'Admin added category: ' . $catName);
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = 'Category already exists';
                } else {
                    $error = 'Failed to add category';
                }
            }
        }
    }
    
    // Delete category
    if (isset($_POST['delete_category'])) {
        $catId = (int)$_POST['category_id'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM resources WHERE category_id = ?");
        $stmt->execute([$catId]);
        $count = $stmt->fetch()['count'];
        
        if ($count > 0) {
            $error = 'Cannot delete category with ' . $count . ' resources';
        } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$catId]);
                $success = 'Category deleted successfully!';
                logActivity('Delete Category', 'Admin deleted category ID: ' . $catId);
            } catch (PDOException $e) {
                $error = 'Failed to delete category';
            }
        }
    }
}

// Get current settings
$siteLogo = getSetting('site_logo', 'logo.png');
$siteLogo2 = getSetting('site_logo2', '');
$siteBackground = getSetting('site_background', '');
$sliderImages = getSetting('slider_images', '');

// Get categories
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

include '../includes/header.php';
?>

<style>
.settings-container {
    max-width: 800px;
    margin: 2rem auto;
    padding: 2rem;
}

.settings-card {
    background: var(--card-bg);
    border-radius: 12px;
    padding: 2rem;
    box-shadow: var(--shadow);
    margin-bottom: 2rem;
}

.settings-card h2 {
    margin-bottom: 1.5rem;
    color: var(--primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.current-preview {
    margin: 1.5rem 0;
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 8px;
    text-align: center;
}

.current-preview img {
    max-width: 200px;
    max-height: 100px;
    object-fit: contain;
    border-radius: 4px;
}

.current-preview p {
    margin-top: 0.5rem;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.upload-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.file-input-wrapper {
    position: relative;
}

.file-input-wrapper input[type="file"] {
    display: none;
}

.file-input-label {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    background: var(--primary);
    color: white;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.file-input-label:hover {
    opacity: 0.9;
    transform: translateY(-2px);
}

.file-name {
    margin-top: 0.5rem;
    font-size: 0.9rem;
    color: var(--text-secondary);
}

.btn-remove {
    background: #dc3545;
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    cursor: pointer;
    margin-top: 0.5rem;
}

.btn-remove:hover {
    opacity: 0.9;
}

.alert {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.background-preview {
    margin-top: 1rem;
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 8px;
    text-align: center;
}

.background-preview img {
    max-width: 100%;
    max-height: 200px;
    object-fit: cover;
    border-radius: 8px;
}
</style>

<div class="settings-container">
    <h1><i class="fas fa-cog"></i> Site Settings</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <!-- Logo Settings -->
    <div class="settings-card">
        <h2><i class="fas fa-image"></i> Site Logo</h2>
        <p>Upload a new logo for your church website. Recommended size: 200x80 pixels.</p>
        
        <div class="current-preview">
            <img src="../assets/images/<?php echo htmlspecialchars($siteLogo); ?>" alt="Current Logo">
            <p>Current Logo</p>
        </div>
        
        <form method="POST" enctype="multipart/form-data" class="upload-form">
            <input type="hidden" name="upload_logo" value="1">
            
            <div class="file-input-wrapper">
                <label for="logo_file" class="file-input-label">
                    <i class="fas fa-upload"></i> Choose Logo Image
                </label>
                <input type="file" id="logo_file" name="logo_file" accept="image/jpeg,image/png,image/gif,image/webp" onchange="displayFileName(this, 'logo-name')">
                <p class="file-name" id="logo-name"></p>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Upload Logo
            </button>
        </form>
    </div>
    
    <!-- Second Logo Settings -->
    <div class="settings-card">
        <h2><i class="fas fa-image"></i> Second Logo (Optional)</h2>
        <p>Upload a second logo to display next to the first logo.</p>
        
        <?php if ($siteLogo2): ?>
            <div class="current-preview">
                <img src="../assets/images/<?php echo htmlspecialchars($siteLogo2); ?>" alt="Current Second Logo">
                <p>Current Second Logo</p>
            </div>
            
            <form method="POST" style="margin-top: 1rem;">
                <input type="hidden" name="remove_logo2" value="1">
                <button type="submit" class="btn-remove">
                    <i class="fas fa-trash"></i> Remove Second Logo
                </button>
            </form>
        <?php else: ?>
            <div class="current-preview">
                <p>No second logo set</p>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" class="upload-form" style="margin-top: 1rem;">
            <input type="hidden" name="upload_logo2" value="1">
            
            <div class="file-input-wrapper">
                <label for="logo_file2" class="file-input-label">
                    <i class="fas fa-upload"></i> Choose Second Logo Image
                </label>
                <input type="file" id="logo_file2" name="logo_file2" accept="image/jpeg,image/png,image/gif,image/webp" onchange="displayFileName(this, 'logo2-name')">
                <p class="file-name" id="logo2-name"></p>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Upload Second Logo
            </button>
        </form>
    </div>
    
    <!-- Background Image Settings -->
    <div class="settings-card">
        <h2><i class="fas fa-wallpaper"></i> Background Image</h2>
        <p>Upload a background image for the login and landing pages. Recommended size: 1920x1080 pixels.</p>
        
        <?php if ($siteBackground): ?>
            <div class="background-preview">
                <img src="../assets/images/<?php echo htmlspecialchars($siteBackground); ?>" alt="Current Background">
                <p>Current Background</p>
            </div>
            
            <form method="POST" style="margin-top: 1rem;">
                <input type="hidden" name="remove_background" value="1">
                <button type="submit" class="btn-remove">
                    <i class="fas fa-trash"></i> Remove Background
                </button>
            </form>
        <?php else: ?>
            <div class="current-preview">
                <p>No background image set</p>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" class="upload-form" style="margin-top: 1rem;">
            <input type="hidden" name="upload_background" value="1">
            
            <div class="file-input-wrapper">
                <label for="background_file" class="file-input-label">
                    <i class="fas fa-upload"></i> Choose Background Image
                </label>
                <input type="file" id="background_file" name="background_file" accept="image/jpeg,image/png,image/gif,image/webp" onchange="displayFileName(this, 'bg-name')">
                <p class="file-name" id="bg-name"></p>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Upload Background
            </button>
        </form>
    </div>
    
    <!-- Slider Images Settings -->
    <div class="settings-card">
        <h2><i class="fas fa-images"></i> Home Page Slider</h2>
        <p>Upload images for the homepage slideshow. Recommended size: 1920x600 pixels. Images will rotate every 10 seconds.</p>
        
        <?php 
        $sliderArray = $sliderImages ? explode(',', $sliderImages) : [];
        if (!empty($sliderArray)): 
        ?>
            <div class="current-preview" style="display: flex; flex-wrap: wrap; gap: 1rem;">
                <?php foreach($sliderArray as $sliderImg): ?>
                    <div style="position: relative;">
                        <img src="../assets/images/<?php echo htmlspecialchars($sliderImg); ?>" alt="Slider" style="max-width: 150px; max-height: 80px; object-fit: contain;">
                        <form method="POST" style="margin-top: 0.5rem;">
                            <input type="hidden" name="remove_slider_image" value="<?php echo htmlspecialchars($sliderImg); ?>">
                            <button type="submit" class="btn-remove" style="font-size: 0.7rem; padding: 0.3rem 0.5rem;">
                                <i class="fas fa-trash"></i> Remove
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="current-preview">
                <p>No slider images set</p>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" class="upload-form" style="margin-top: 1rem;">
            <input type="hidden" name="upload_slider" value="1">
            
            <div class="file-input-wrapper">
                <label for="slider_files" class="file-input-label">
                    <i class="fas fa-upload"></i> Choose Slider Images (multiple)
                </label>
                <input type="file" id="slider_files" name="slider_files[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple onchange="displayFileName(this, 'slider-name')">
                <p class="file-name" id="slider-name"></p>
                <p style="font-size: 0.75rem; color: var(--text-light); margin-top: 0.5rem;">
                    <i class="fas fa-info-circle"></i> Recommended size: 1920x400 pixels (wide banner). Images will be automatically adjusted to fit.
                </p>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Upload Slider Images
            </button>
        </form>
    </div>
</div>

<!-- Categories Section -->
<div class="settings-container">
    <div class="settings-card">
        <h2><i class="fas fa-folder-tree"></i> Manage Categories</h2>
        
        <!-- Add Category Form -->
        <form method="POST" style="margin-bottom: 2rem; padding-bottom: 2rem; border-bottom: 1px solid var(--border-color);">
            <input type="hidden" name="add_category" value="1">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 1rem; align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Category Name</label>
                    <input type="text" name="category_name" class="form-control" placeholder="e.g., Media" required>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Icon</label>
                    <select name="category_icon" class="form-control">
                        <option value="folder">📁 Folder</option>
                        <option value="book">📖 Book</option>
                        <option value="video">🎬 Video</option>
                        <option value="image">📷 Image</option>
                        <option value="audio">🎵 Audio</option>
                        <option value="music">🎵 Music</option>
                        <option value="film">🎬 Film</option>
                        <option value="camera">📷 Camera</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add
                </button>
            </div>
            
            <div class="form-group" style="margin-top: 1rem; margin-bottom: 0;">
                <label class="form-label">Description</label>
                <input type="text" name="category_description" class="form-control" placeholder="Brief description">
            </div>
        </form>
        
        <!-- Categories List -->
        <h3 style="margin-bottom: 1rem;">Existing Categories</h3>
        <?php if (!empty($categories)): ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem;">
            <?php foreach ($categories as $cat): ?>
            <div style="background: var(--bg-secondary); padding: 1rem; border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <i class="fas fa-<?php echo htmlspecialchars($cat['icon']); ?>"></i>
                    <strong><?php echo htmlspecialchars($cat['name']); ?></strong>
                </div>
                <form method="POST" onsubmit="return confirm('Delete this category?');" style="display: inline;">
                    <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                    <button type="submit" name="delete_category" class="btn-icon btn-delete" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p>No categories yet.</p>
        <?php endif; ?>
    </div>
</div>

<script>
function displayFileName(input, outputId) {
    const output = document.getElementById(outputId);
    if (input.files && input.files[0]) {
        output.textContent = 'Selected: ' + input.files[0].name;
    }
}
</script>

<?php include '../includes/footer.php'; ?>
