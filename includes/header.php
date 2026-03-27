<?php
/**
 * Header Include File
 * Christ Apostolic Student and Associates Digital Library (CASA-UCC)
 */

// Determine base path for assets - works from any directory
$basePath = '';
$scriptPath = $_SERVER['PHP_SELF'] ?? '';
if (strpos($scriptPath, '/member/') !== false || strpos($scriptPath, '/admin/') !== false) {
    $basePath = '../';
}
?>

<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="theme-color" content="#0056b3">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="format-detection" content="telephone=no">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    
    <?php 
    // Get background image setting for body style
    $siteBackground = getSetting('site_background', '');
    $bodyStyle = $siteBackground ? "background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('" . $basePath . "assets/images/" . htmlspecialchars($siteBackground) . "'); background-size: cover; background-position: center; background-attachment: fixed;" : '';
    if ($bodyStyle): ?>
    <style>
        body { <?php echo $bodyStyle; ?> }
        .main-content { background: rgba(255,255,255,0.95); border-radius: 8px; margin: 1rem; padding: 1.5rem; }
        .dark-mode .main-content { background: rgba(30,30,30,0.95); }
        @media (max-width: 768px) {
            .main-content { 
                margin: 52px 0.25rem 0.5rem !important; 
                padding: 0.75rem !important;
                border-radius: 6px !important;
            }
        }
        @media (max-width: 400px) {
            .main-content { 
                margin: 52px 0.25rem 0.5rem !important; 
                padding: 0.625rem !important;
            }
        }
    </style>
    <?php endif; ?>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Main CSS -->
    <link rel="stylesheet" href="<?php echo $basePath; ?>assets/css/style.css">
    
    <?php if (isset($extraCSS)): ?>
    <?php echo $extraCSS; ?>
    <?php endif; ?>
    
    <!-- Favicon (optional - no favicon file present) -->
</head>
<body class="<?php echo isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light'; ?>-mode">
    
    <!-- Navigation -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <div class="nav-logo-container" style="display: flex; align-items: center; gap: 0.2rem; flex-wrap: wrap;">
                <?php 
                $siteLogo = getSetting('site_logo', 'logo.png');
                $siteLogo2 = getSetting('site_logo2', '');
                ?>
                <?php if ($siteLogo2): ?>
                    <a href="https://www.facebook.com/cacheadoffice" target="_blank">
                        <img src="<?php echo $basePath; ?>assets/images/<?php echo htmlspecialchars($siteLogo2); ?>" alt="Facebook" class="logo-img">
                    </a>
                <?php endif; ?>
                <a href="https://www.facebook.com/casaghnational" target="_blank" class="nav-logo">
                    <img src="<?php echo $basePath; ?>assets/images/<?php echo htmlspecialchars($siteLogo); ?>" alt="Church Logo" class="logo-img">
                    <?php if ($siteLogo2): ?>
                        <span class="logo-separator">|</span>
                    <?php endif; ?>
                    <span class="site-title">Christ Apostolic Student<br>and Associates (CASA-UCC)</span>
                </a>
            </div>
            
            
            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
                <span></span>
                <span></span>
                <span></span>
            </button>
             
            </div>
            <div class="nav-menu" id="navMenu">
                <ul class="nav-links">
                    <li><a href="/index.php" class="<?php echo basename($_SERVER['PHP_SELF'] ?? '') == 'index.php' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i> Home
                    </a></li>
                    <li><a href="/bible-quotes.php" class="<?php echo basename($_SERVER['PHP_SELF'] ?? '') == 'bible-quotes.php' ? 'active' : ''; ?>">
                        <i class="fas fa-bible"></i> Bible Quotes
                    </a></li>
                    
                    <?php if (isLoggedIn()): ?>
                        <li><a href="/member/library.php" class="<?php echo strpos($_SERVER['PHP_SELF'] ?? '', 'library') !== false ? 'active' : ''; ?>">
                            <i class="fas fa-book-open"></i> Library
                        </a></li>
                        
                        
                        <?php if (isAdmin()): ?>
                        <li><a href="/admin/dashboard.php" class="<?php echo strpos($_SERVER['PHP_SELF'] ?? '', 'admin') !== false ? 'active' : ''; ?>">
                            <i class="fas fa-cog"></i> Dashboard
                        </a></li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                
                <div class="nav-actions">
                    <!-- Theme Toggle -->
                    <button class="theme-toggle" id="themeToggle" aria-label="Toggle theme">
                        <i class="fas fa-moon"></i>
                    </button>
                    
                    <?php if (isLoggedIn()): ?>
                        <?php if (isAdmin()): ?>
                        <!-- Notifications (Admin Only) -->
                        <div class="notification-wrapper">
                            <button class="notification-btn" id="notificationBtn">
                                <i class="fas fa-bell"></i>
                                <span class="notification-badge" id="notificationBadge">0</span>
                            </button>
                            <div class="notification-dropdown" id="notificationDropdown">
                                <div class="notification-header">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <input type="checkbox" id="selectAllNotifications" onchange="toggleSelectAllNotifications()">
                                        <h4>Notifications</h4>
                                    </div>
                                    <?php if (isAdmin()): ?>
                                    <div class="notification-actions">
                                        <button class="btn-link" onclick="deleteSelectedNotifications()" title="Delete Selected" id="deleteSelectedBtn" style="display: none;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <button class="btn-link" onclick="clearAllNotifications()" title="Clear All">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="notification-list" id="notificationList">
                                    <div class="notification-empty">
                                        <i class="fas fa-bell-slash"></i>
                                        <p>Loading...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- User Menu -->
                        <div class="user-menu">
                            <button class="user-btn" id="userMenuBtn">
                                <?php $avatarBase = strpos($_SERVER['PHP_SELF'], '/member/') !== false || strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../' : ''; ?>
                                <?php if (isset($_SESSION['avatar']) && $_SESSION['avatar']): ?>
                                    <img src="<?php echo $avatarBase; ?>uploads/avatars/<?php echo $_SESSION['avatar']; ?>" alt="User" class="user-avatar">
                                <?php else: ?>
                                    <div class="user-avatar-placeholder">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="user-name"><?php echo $_SESSION['name']; ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            
                            <div class="dropdown-menu" id="userDropdown">
                                <a href="/profile.php"><i class="fas fa-user-circle"></i> Profile</a>
                                <?php if (isAdmin()): ?>
                                <a href="#" onclick="switchNotificationTab('resources')"><i class="fas fa-book"></i> New Resources</a>
                                <a href="#" onclick="switchNotificationTab('bookmarks')"><i class="fas fa-bookmark"></i> Bookmarks</a>
                                <a href="#" onclick="switchNotificationTab('activities')"><i class="fas fa-history"></i> Activities</a>
                                <a href="#" onclick="switchNotificationTab('comments')"><i class="fas fa-comments"></i> Comments</a>
                                <hr>
                                <?php endif; ?>
                                <a href="/member/bookmarks.php"><i class="fas fa-bookmark"></i> My Bookmarks</a>
                                <a href="/member/library.php"><i class="fas fa-book-open"></i> Library</a>
                                <hr>
                                <a href="/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="auth-buttons">
                            <a href="/login.php" class="btn btn-outline">Login</a>
                            <a href="/register.php" class="btn btn-primary">Register</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Mobile Menu Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>
    
    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>
    
    <!-- Main Content -->
    <main class="main-content">
