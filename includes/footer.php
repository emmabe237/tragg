<?php
// Determine base path for assets - works from any directory
$basePath = '';
$scriptPath = $_SERVER['PHP_SELF'] ?? '';
if (strpos($scriptPath, '/member/') !== false || strpos($scriptPath, '/admin/') !== false) {
    $basePath = '../';
}
?>
    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-grid">
                <!-- About Section -->
                <div class="footer-section">
                    <?php $siteLogo = getSetting('site_logo', 'logo.png'); ?>
                    <h3><img src="<?php echo $basePath; ?>assets/images/<?php echo htmlspecialchars($siteLogo); ?>" alt="Church Logo" class="footer-logo"> <?php echo SITE_NAME; ?></h3>
                    <p>CASA....With A Vision</p>
                    <p>CASA....Come And See</p>
                    <p>CASAAAA....With A Strong Vision</p>
                    <div class="social-links">
                        <a href="https://www.facebook.com/casaCACInt" target="_blank" aria-label="Facebook"><i class="fab fa-facebook-f"></i> <span class="social-name">Facebook</span></a>
                        <a href="https://vm.tiktok.com/ZS9RjEvWoerkV-xHX69/" target="_blank" aria-label="TikTok"><i class="fab fa-tiktok"></i> <span class="social-name">TikTok</span></a>
                        <a href="https://youtube.com/@casaucc2790?si=ELmU31-BhVQRKD-4" target="_blank" aria-label="YouTube"><i class="fab fa-youtube"></i> <span class="social-name">YouTube</span></a>
                        <a href="https://www.instagram.com/casaucc?igsh=YzljYTk1oDg3Zg==" target="_blank" aria-label="Instagram"><i class="fab fa-instagram"></i> <span class="social-name">Instagram</span></a>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="/index.php"><i class="fas fa-chevron-right"></i> Home</a></li>
                        <li><a href="/bible-quotes.php"><i class="fas fa-chevron-right"></i> Bible Quotes</a></li>
                        <li><a href="/member/library.php"><i class="fas fa-chevron-right"></i> Library</a></li>
                        <li><a href="/login.php"><i class="fas fa-chevron-right"></i> Login</a></li>
                        <li><a href="/register.php"><i class="fas fa-chevron-right"></i> Register</a></li>
                    </ul>
                </div>
                
                <!-- Categories -->
                <div class="footer-section">
                    <h4>Categories</h4>
                    <ul>
                        <?php
                        // Get categories for footer
                        global $pdo;
                        try {
                            $stmt = $pdo->query("SELECT * FROM categories LIMIT 5");
                            while ($cat = $stmt->fetch()):
                        ?>
                        <li><a href="/member/library.php?category=<?php echo $cat['id']; ?>">
                            <i class="fas fa-chevron-right"></i> <?php echo htmlspecialchars($cat['name']); ?>
                        </a></li>
                        <?php 
                            endwhile;
                        } catch (Exception $e) {
                            // Fallback categories if DB not available
                        ?>
                        <li><a href="/member/library.php"><i class="fas fa-chevron-right"></i> Bible Study</a></li>
                        <li><a href="/member/library.php"><i class="fas fa-chevron-right"></i> Sermons</a></li>
                        <li><a href="/member/library.php"><i class="fas fa-chevron-right"></i> Academic</a></li>
                        <li><a href="/member/library.php"><i class="fas fa-chevron-right"></i> Youth</a></li>
                        <?php } ?>
                    </ul>
                </div>
                
                <!-- Contact -->
                <div class="footer-section">
                    <h4>Contact Us</h4>
                    <ul class="contact-info">
                        <li><i class="fas fa-map-marker-alt"></i> University Of Cape Coast, CASA-UCC</li>
                        <li><i class="fas fa-phone"></i> +233597412125</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Christ Apostolic Student and Associates (CASA-UCC). All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <!-- Loading Spinner -->
    <div class="loader" id="pageLoader">
        <div class="spinner"></div>
        <p>Loading...</p>
    </div>
    
    <!-- JavaScript -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <script src="<?php echo $basePath; ?>assets/js/main.js"></script>
    
    <?php if (isset($extraJS)): ?>
    <?php echo $extraJS; ?>
    <?php endif; ?>
</body>
</html>
