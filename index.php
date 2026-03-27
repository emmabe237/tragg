<?php
/**
 * Home Page
 * Church Digital Library System
 */

require_once 'includes/db.php';

$pageTitle = 'Home';

// Get categories
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Get featured resources
// Get recent resources (last 2 days only)
try {
    $stmt = $pdo->query("
        SELECT r.*, c.name as category_name, u.name as uploader_name 
        FROM resources r 
        LEFT JOIN categories c ON r.category_id = c.id 
        LEFT JOIN users u ON r.uploaded_by = u.id 
        WHERE r.created_at >= DATE_SUB(NOW(), INTERVAL 2 DAY)
        ORDER BY r.created_at DESC 
        LIMIT 8
    ");
    $recentResources = $stmt->fetchAll();
} catch (PDOException $e) {
    $recentResources = [];
}

// Get stats
try {
    $resourceCount = $pdo->query("SELECT COUNT(*) FROM resources")->fetch()['COUNT(*)'];
    $userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetch()['COUNT(*)'];
    $downloadCount = $pdo->query("SELECT SUM(download_count) FROM resources")->fetch()['SUM(download_count)'] ?? 0;
    $totalViews = $pdo->query("SELECT SUM(view_count) FROM resources")->fetch()['SUM(view_count)'] ?? 0;
} catch (PDOException $e) {
    $resourceCount = 0;
    $userCount = 0;
    $downloadCount = 0;
    $totalViews = 0;
}

// Get slider images BEFORE header so extraCSS works
$sliderImages = getSetting('slider_images', '');
$sliderArray = $sliderImages ? explode(',', $sliderImages) : [];

$extraCSS = '<style>
.slider-container {
    position: relative;
    width: 100%;
    height: 400px;
    overflow: hidden;
    background: #000;
}
@media (max-width: 768px) {
    .slider-container {
        height: 180px !important;
    }
}
@media (max-width: 480px) {
    .slider-container {
        height: 120px !important;
    }
}
@media (max-width: 400px) {
    .slider-container {
        height: 100px !important;
    }
}
.slider-wrapper {
    position: relative;
    width: 100%;
    height: 100%;
}
.slide {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    transition: opacity 1s ease-in-out;
    display: flex;
    align-items: center;
    justify-content: center;
}
.slide.active {
    opacity: 1;
}
.slide img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center center;
}
.slider-nav {
    position: absolute;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 10px;
    z-index: 10;
}
.slider-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: rgba(255,255,255,0.5);
    cursor: pointer;
    border: 2px solid white;
}
@media (max-width: 480px) {
    .slider-dot {
        width: 8px !important;
        height: 8px !important;
    }
    .slider-nav {
        bottom: 10px !important;
    }
}
.slider-dot.active {
    background: #fff;
}
</style>';

include 'includes/header.php';

$extraJS = '<script>
let currentSlide = 0;
const slides = document.querySelectorAll(".slide");
if (slides.length > 0) {
    setInterval(() => {
        slides[currentSlide].classList.remove("active");
        currentSlide = (currentSlide + 1) % slides.length;
        slides[currentSlide].classList.add("active");
    }, 10000); // 10 seconds
}
</script>';
?>

<!-- Hero Section -->
<?php if (!empty($sliderArray)): ?>
<!-- Slider -->
<div class="slider-container">
    <div class="slider-wrapper">
        <?php foreach($sliderArray as $index => $sliderImg): ?>
            <div class="slide<?php echo $index === 0 ? ' active' : ''; ?>">
                <img src="assets/images/<?php echo htmlspecialchars($sliderImg); ?>" alt="Slide <?php echo $index + 1; ?>">
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<section class="hero">
    <div class="hero-content">
        <h1 class="hero-title">Welcome to CASA-UCC Official Page</h1>
        <p class="hero-subtitle">Access spiritual and academic resources anytime, anywhere</p>
        
        <form class="hero-search" action="member/library.php" method="GET">
            <input type="text" name="search" placeholder="Search for sermons, Bible studies, and more...">
            <button type="submit"><i class="fas fa-search"></i> Search</button>
        </form>
    </div>
</section>

<!-- Categories Section -->
<section class="categories-section">
    <div class="section-header">
        <h2 class="section-title">Browse by Category</h2>
        <p>Explore our collection organized by topic</p>
    </div>
    
    <div class="categories-grid">
        <?php 
        $icons = ['book', 'microphone', 'graduation-cap', 'users', 'film'];
        $i = 0;
        foreach ($categories as $category): 
        ?>
        <a href="member/library.php?category=<?php echo $category['id']; ?>" class="category-card">
            <div class="category-icon">
                <i class="fas fa-<?php echo $icons[$i % count($icons)]; ?>"></i>
            </div>
            <h3><?php echo htmlspecialchars($category['name']); ?></h3>
            <p><?php echo htmlspecialchars($category['description'] ?? ''); ?></p>
        </a>
        <?php 
        $i++;
        endforeach; 
        
        // Fallback if no categories in DB
        if (empty($categories)):
        ?>
        <a href="member/library.php?category=1" class="category-card">
            <div class="category-icon"><i class="fas fa-book"></i></div>
            <h3>Bible Study</h3>
            <p>Study materials and commentary</p>
        </a>
        <a href="member/library.php?category=2" class="category-card">
            <div class="category-icon"><i class="fas fa-microphone"></i></div>
            <h3>Sermons</h3>
            <p>Sunday sermons and preaching</p>
        </a>
        <a href="member/library.php?category=3" class="category-card">
            <div class="category-icon"><i class="fas fa-graduation-cap"></i></div>
            <h3>Academic</h3>
            <p>Theological resources</p>
        </a>
        <a href="member/library.php?category=4" class="category-card">
            <div class="category-icon"><i class="fas fa-users"></i></div>
            <h3>Youth</h3>
            <p>Youth ministry materials</p>
        </a>
        <a href="member/library.php?category=5" class="category-card">
            <div class="category-icon"><i class="fas fa-film"></i></div>
            <h3>Media</h3>
            <p>Videos, audio and multimedia</p>
        </a>
        <?php endif; ?>
    </div>
</section>

<!-- Recent Resources -->
<section class="resources-section">
    <div class="section-header">
        <h2 class="section-title">Recently Added</h2>
        <p>Latest resources added to our library</p>
    </div>
    
    <?php if (!empty($recentResources)): ?>
    <div class="resources-grid">
        <?php foreach ($recentResources as $resource): ?>
        <div class="resource-card">
            <div class="resource-thumbnail">
                <?php if ($resource['file_type'] === 'image'): ?>
                    <img src="uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" 
                         alt="<?php echo htmlspecialchars($resource['title']); ?>">
                <?php elseif ($resource['file_type'] === 'video'): ?>
                    <?php 
                    // Get YouTube thumbnail
                    $thumb = '';
                    $isYouTube = preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $resource['file_path'], $matches);
                    if ($isYouTube) {
                        $thumb = 'https://img.youtube.com/vi/' . $matches[1] . '/hqdefault.jpg';
                    }
                    ?>
                    <?php if ($thumb): ?>
                    <img src="<?php echo $thumb; ?>" alt="Video">
                    <?php else: ?>
                    <div class="resource-thumb-video">
                        <i class="fas fa-video"></i>
                    </div>
                    <?php endif; ?>
                    <a href="member/view.php?id=<?php echo $resource['id']; ?>" class="resource-play-btn">
                        <i class="fas fa-play"></i>
                    </a>
                <?php elseif ($resource['file_type'] === 'audio'): ?>
                    <div class="resource-thumb-audio">
                        <i class="fas fa-music"></i>
                    </div>
                    <a href="member/view.php?id=<?php echo $resource['id']; ?>" class="resource-play-btn">
                        <i class="fas fa-play"></i>
                    </a>
                <?php else: 
                    // Document - show different icons based on file extension
                    $ext = pathinfo($resource['file_path'], PATHINFO_EXTENSION);
                    $docIcon = 'file-alt';
                    $docClass = 'document';
                    if (in_array($ext, ['pdf'])) { $docIcon = 'file-pdf'; $docClass = 'pdf'; }
                    elseif (in_array($ext, ['doc', 'docx'])) { $docIcon = 'file-word'; $docClass = 'word'; }
                    elseif (in_array($ext, ['xls', 'xlsx'])) { $docIcon = 'file-excel'; $docClass = 'excel'; }
                    elseif (in_array($ext, ['ppt', 'pptx'])) { $docIcon = 'file-powerpoint'; $docClass = 'powerpoint'; }
                ?>
                    <div class="resource-thumb-document <?php echo $docClass; ?>">
                        <i class="fas fa-<?php echo $docIcon; ?>"></i>
                    </div>
                <?php endif; ?>
                <span class="resource-type-badge <?php echo $resource['file_type']; ?>">
                    <?php echo ucfirst($resource['file_type']); ?>
                </span>
            </div>
            <div class="resource-content">
                <span class="resource-category"><?php echo htmlspecialchars($resource['category_name'] ?? 'Uncategorized'); ?></span>
                <h3 class="resource-title">
                    <a href="member/view.php?id=<?php echo $resource['id']; ?>">
                        <?php echo htmlspecialchars($resource['title']); ?>
                    </a>
                </h3>
                <p class="resource-description"><?php echo htmlspecialchars($resource['description'] ?? ''); ?></p>
                <div class="resource-meta">
                    <span><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($resource['created_at'])); ?></span>
                    <span><i class="fas fa-eye"></i> <?php echo $resource['view_count']; ?></span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-folder-open"></i>
        <h3>No resources yet</h3>
        <p>Be the first to upload content to our library</p>
        <?php if (isAdmin()): ?>
        <a href="admin/upload.php" class="btn btn-primary">
            <i class="fas fa-upload"></i> Upload Resource
        </a>
        <?php elseif (!isLoggedIn()): ?>
        <a href="login.php" class="btn btn-primary">
            <i class="fas fa-sign-in-alt"></i> Login to Upload
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <div style="text-align: center; margin-top: 2rem;">
        <a href="member/library.php" class="btn btn-secondary btn-lg">
            <i class="fas fa-book-open"></i> Browse All Resources
        </a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
