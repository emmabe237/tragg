/**
 * Church Digital Library - Main JavaScript
 */

(function() {
    'use strict';
    
    // DOM Elements
    const $ = jQuery;
    
    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        initNavbar();
        initTheme();
        initModals();
        initToasts();
        initUploadArea();
        initTabs();
        initSearch();
        initLoaders();
        initBookmarks();
        initInfiniteScroll();
        initLibrary();
        initNotifications();
    });
    
    // Navbar
    function initNavbar() {
        const navToggle = document.getElementById('navToggle');
        const navMenu = document.getElementById('navMenu');
        const mobileOverlay = document.getElementById('mobileOverlay');
        
        if (navToggle && navMenu) {
            navToggle.addEventListener('click', function() {
                navMenu.classList.toggle('show');
                mobileOverlay.classList.toggle('show');
                navToggle.classList.toggle('active');
            });
            
            if (mobileOverlay) {
                mobileOverlay.addEventListener('click', function() {
                    navMenu.classList.remove('show');
                    mobileOverlay.classList.remove('show');
                    navToggle.classList.remove('active');
                });
            }
        }
        
        // User dropdown
        const userMenuBtn = document.getElementById('userMenuBtn');
        const userDropdown = document.getElementById('userDropdown');
        
        if (userMenuBtn && userDropdown) {
            userMenuBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                userDropdown.classList.toggle('show');
            });
            
            document.addEventListener('click', function() {
                userDropdown.classList.remove('show');
            });
        }
    }
    
    // Theme Toggle
    function initTheme() {
        const themeToggle = document.getElementById('themeToggle');
        
        if (themeToggle) {
            themeToggle.addEventListener('click', function() {
                const body = document.body;
                const icon = this.querySelector('i');
                
                if (body.classList.contains('dark-mode')) {
                    body.classList.remove('dark-mode');
                    body.classList.add('light-mode');
                    icon.classList.remove('fa-sun');
                    icon.classList.add('fa-moon');
                    document.cookie = 'theme=light; path=/; max-age=' + (365 * 24 * 60 * 60);
                } else {
                    body.classList.remove('light-mode');
                    body.classList.add('dark-mode');
                    icon.classList.remove('fa-moon');
                    icon.classList.add('fa-sun');
                    document.cookie = 'theme=dark; path=/; max-age=' + (365 * 24 * 60 * 60);
                }
            });
        }
        
        // Check saved theme
        const savedTheme = getCookie('theme');
        if (savedTheme === 'dark') {
            document.body.classList.add('dark-mode');
            if (themeToggle) {
                const icon = themeToggle.querySelector('i');
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            }
        }
    }
    
    // Modals
    function initModals() {
        const modals = document.querySelectorAll('.modal');
        
        modals.forEach(modal => {
            const closeBtn = modal.querySelector('.modal-close');
            const cancelBtn = modal.querySelector('.btn-cancel');
            
            if (closeBtn) {
                closeBtn.addEventListener('click', () => closeModal(modal));
            }
            
            if (cancelBtn) {
                cancelBtn.addEventListener('click', () => closeModal(modal));
            }
            
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeModal(modal);
                }
            });
        });
        
        // ESC key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                modals.forEach(modal => closeModal(modal));
            }
        });
    }
    
    window.openModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    };
    
    window.closeModal = function(modal) {
        if (typeof modal === 'string') {
            modal = document.getElementById(modal);
        }
        if (modal) {
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }
    };
    
    // Toasts
    function initToasts() {
        window.showToast = function(message, type = 'info', duration = 4000) {
            const container = document.getElementById('toastContainer');
            if (!container) return;
            
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-times-circle',
                warning: 'fa-exclamation-circle',
                info: 'fa-info-circle'
            };
            
            toast.innerHTML = `
                <i class="fas ${icons[type]} toast-icon"></i>
                <span class="toast-message">${message}</span>
                <button class="toast-close"><i class="fas fa-times"></i></button>
            `;
            
            container.appendChild(toast);
            
            // Animate in
            setTimeout(() => toast.classList.add('show'), 10);
            
            // Close button
            const closeBtn = toast.querySelector('.toast-close');
            closeBtn.addEventListener('click', () => removeToast(toast));
            
            // Auto remove
            setTimeout(() => removeToast(toast), duration);
        };
        
        function removeToast(toast) {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }
    }
    
    // Upload Area
    function initUploadArea() {
        const uploadAreas = document.querySelectorAll('.upload-area');
        
        uploadAreas.forEach(area => {
            const input = area.querySelector('input[type="file"]');
            
            if (!input) return;
            
            area.addEventListener('click', () => input.click());
            
            area.addEventListener('dragover', (e) => {
                e.preventDefault();
                area.classList.add('dragover');
            });
            
            area.addEventListener('dragleave', () => {
                area.classList.remove('dragover');
            });
            
            area.addEventListener('drop', (e) => {
                e.preventDefault();
                area.classList.remove('dragover');
                
                if (e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    handleFileSelect(input, area);
                }
            });
            
            input.addEventListener('change', () => {
                handleFileSelect(input, area);
            });
        });
    }
    
    function handleFileSelect(input, area) {
        const previewContainer = area.parentElement.querySelector('.upload-preview');
        
        if (!previewContainer) return;
        
        previewContainer.innerHTML = '';
        
        Array.from(input.files).forEach(file => {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                const item = document.createElement('div');
                item.className = 'upload-preview-item';
                
                if (file.type.startsWith('image/')) {
                    item.innerHTML = `
                        <img src="${e.target.result}" alt="${file.name}">
                        <button type="button" class="upload-preview-remove"><i class="fas fa-times"></i></button>
                    `;
                } else {
                    item.innerHTML = `
                        <div style="display:flex;align-items:center;justify-content:center;height:100%;background:var(--bg-primary);">
                            <i class="fas fa-file" style="font-size:2rem;color:var(--primary);"></i>
                        </div>
                        <button type="button" class="upload-preview-remove"><i class="fas fa-times"></i></button>
                    `;
                }
                
                item.querySelector('.upload-preview-remove').addEventListener('click', () => {
                    item.remove();
                });
                
                previewContainer.appendChild(item);
            };
            
            reader.readAsDataURL(file);
        });
    }
    
    // Tabs
    function initTabs() {
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');
        
        tabBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const target = this.dataset.tab;
                
                tabBtns.forEach(b => b.classList.remove('active'));
                tabContents.forEach(c => c.classList.remove('active'));
                
                this.classList.add('active');
                document.getElementById(target).classList.add('active');
            });
        });
    }
    
    // Search
    function initSearch() {
        const searchInputs = document.querySelectorAll('.live-search');
        
        searchInputs.forEach(input => {
            let timeout;
            
            input.addEventListener('input', function() {
                clearTimeout(timeout);
                
                const query = this.value.trim();
                const resultsContainer = this.closest('.search-box')?.nextElementSibling;
                
                if (query.length < 2) {
                    if (resultsContainer) {
                        resultsContainer.innerHTML = '';
                    }
                    return;
                }
                
                timeout = setTimeout(() => {
                    performLiveSearch(query, resultsContainer);
                }, 300);
            });
        });
    }
    
    function performLiveSearch(query, container) {
        if (!container) return;
        
        // Show loading
        container.innerHTML = '<div class="text-center p-3"><i class="fas fa-spinner fa-spin"></i> Searching...</div>';
        
        // Make AJAX request
        $.ajax({
            url: 'api/search.php',
            type: 'GET',
            data: { q: query },
            success: function(response) {
                container.innerHTML = response;
            },
            error: function() {
                container.innerHTML = '<div class="text-center p-3">Search error. Please try again.</div>';
            }
        });
    }
    
    // Loaders
    function initLoaders() {
        const loader = document.getElementById('pageLoader');
        
        if (loader) {
            setTimeout(() => {
                loader.classList.add('hidden');
            }, 500);
        }
        
        // Show loader on form submit
        document.addEventListener('submit', function(e) {
            const submitBtn = e.target.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            }
        });
    }
    
    // Bookmarks
    function initBookmarks() {
        const bookmarkBtns = document.querySelectorAll('.bookmark-btn');
        
        bookmarkBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                
                const resourceId = this.dataset.id;
                const isActive = this.classList.contains('active');
                
                $.ajax({
                    url: '/api/bookmark.php',
                    type: 'POST',
                    data: {
                        resource_id: resourceId,
                        action: isActive ? 'remove' : 'add'
                    },
                    success: function(response) {
                        const data = JSON.parse(response);
                        if (data.success) {
                            btn.classList.toggle('active');
                            // Toggle icon between far (outline) and fas (filled)
                            const icon = btn.querySelector('i');
                            if (btn.classList.contains('active')) {
                                icon.classList.remove('far');
                                icon.classList.add('fas');
                            } else {
                                icon.classList.remove('fas');
                                icon.classList.add('far');
                            }
                            showToast(data.message, 'success');
                        } else {
                            showToast(data.message, 'error');
                        }
                    },
                    error: function() {
                        showToast('An error occurred', 'error');
                    }
                });
            });
        });
    }
    
    // Infinite Scroll
    function initInfiniteScroll() {
        const loadMoreBtn = document.getElementById('loadMoreBtn');
        
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', function() {
                loadMoreResources(this);
            });
        }
    }
    
    window.loadMoreResources = function(btn) {
        const page = parseInt(btn.dataset.page) || 1;
        const container = document.getElementById('resourcesContainer');
        const category = document.getElementById('categoryFilter')?.value || '';
        const search = document.getElementById('searchQuery')?.value || '';
        
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
        
        $.ajax({
            url: 'api/resources.php',
            type: 'GET',
            data: {
                page: page + 1,
                category: category,
                search: search,
                action: 'load_more'
            },
            success: function(response) {
                if (response.trim()) {
                    container.insertAdjacentHTML('beforeend', response);
                    btn.dataset.page = page + 1;
                    btn.disabled = false;
                    btn.innerHTML = 'Load More';
                } else {
                    btn.style.display = 'none';
                }
            },
            error: function() {
                btn.disabled = false;
                btn.innerHTML = 'Load More';
                showToast('Error loading resources', 'error');
            }
        });
    };
    
    // AJAX File Upload
    window.ajaxUpload = function(formData, progressCallback, completeCallback) {
        $.ajax({
            url: 'api/upload.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                const xhr = new XMLHttpRequest();
                
                xhr.upload.addEventListener('progress', function(e) {
                    if (e.lengthComputable && progressCallback) {
                        const percent = Math.round((e.loaded / e.total) * 100);
                        progressCallback(percent);
                    }
                });
                
                return xhr;
            },
            success: function(response) {
                try {
                    const data = typeof response === 'string' ? JSON.parse(response) : response;
                    completeCallback(data);
                } catch (e) {
                    completeCallback({ success: false, message: 'Invalid response' });
                }
            },
            error: function(xhr) {
                completeCallback({ 
                    success: false, 
                    message: xhr.responseJSON?.message || 'Upload failed' 
                });
            }
        });
    };
    
    // Category Filter
    window.filterByCategory = function(categoryId) {
        const url = new URL(window.location.href);
        
        if (categoryId) {
            url.searchParams.set('category', categoryId);
        } else {
            url.searchParams.delete('category');
        }
        
        window.location.href = url.toString();
    };
    
    // Resource View Counter
    window.trackView = function(resourceId) {
        $.ajax({
            url: 'api/view.php',
            type: 'POST',
            data: { resource_id: resourceId }
        });
    };
    
    // Download Counter
    window.trackDownload = function(resourceId) {
        $.ajax({
            url: 'api/download.php',
            type: 'POST',
            data: { resource_id: resourceId }
        });
    };
    
    // Library Page Interactivity
    function initLibrary() {
        // Category Pills Interactivity
        const categoryPills = document.querySelectorAll('.category-pill');
        
        categoryPills.forEach(pill => {
            pill.addEventListener('click', function() {
                // Remove active class from all pills
                categoryPills.forEach(p => p.classList.remove('active'));
                // Add active class to clicked pill
                this.classList.add('active');
                
                // Get category from data attribute
                const categoryId = this.dataset.category;
                
                // Update URL and reload
                filterByCategory(categoryId);
            });
        });
        
        // Resource Card Hover Effects
        const resourceCards = document.querySelectorAll('.resource-card');
        
        resourceCards.forEach((card, index) => {
            // Staggered animation on load
            card.style.animationDelay = (index * 0.1) + 's';
            
            // Enhanced hover effect
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = '';
            });
        });
        
        // Search Box Focus Animation
        const librarySearch = document.querySelector('.library-container .search-box input');
        
        if (librarySearch) {
            librarySearch.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            librarySearch.addEventListener('blur', function() {
                this.parentElement.classList.remove('focused');
            });
        }
        
        // Sort Select Change Animation
        const sortSelect = document.querySelector('.sort-select');
        
        if (sortSelect) {
            sortSelect.addEventListener('change', function() {
                // Add loading animation
                const container = document.querySelector('.resource-grid');
                if (container) {
                    container.style.opacity = '0.5';
                    container.style.transition = 'opacity 0.3s ease';
                }
                
                // Submit the form
                const form = this.closest('form');
                if (form) {
                    form.submit();
                }
            });
        }
        
        // Filter Toggle Animation
        const filterBtn = document.querySelector('.filter-btn');
        const filterGroup = document.querySelector('.filter-group');
        
        if (filterBtn && filterGroup) {
            filterBtn.addEventListener('click', function() {
                filterGroup.classList.toggle('show');
                
                if (filterGroup.classList.contains('show')) {
                    filterGroup.style.maxHeight = filterGroup.scrollHeight + 'px';
                    filterGroup.style.opacity = '1';
                } else {
                    filterGroup.style.maxHeight = '0';
                    filterGroup.style.opacity = '0';
                }
            });
        }
        
        // Lazy Load Images
        const lazyImages = document.querySelectorAll('.resource-thumbnail[data-src]');
        
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                        imageObserver.unobserve(img);
                    }
                });
            });
            
            lazyImages.forEach(img => imageObserver.observe(img));
        } else {
            // Fallback for older browsers
            lazyImages.forEach(img => {
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
            });
        }
        
        // Quick View Button
        const quickViewBtns = document.querySelectorAll('.quick-view-btn');
        
        quickViewBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const resourceId = this.dataset.id;
                showQuickView(resourceId);
            });
        });
    }
    
    // Quick View Modal
    window.showQuickView = function(resourceId) {
        // Fetch resource details via AJAX
        $.ajax({
            url: 'api/resources.php',
            type: 'GET',
            data: { id: resourceId, action: 'quick_view' },
            success: function(response) {
                try {
                    const data = typeof response === 'string' ? JSON.parse(response) : response;
                    // Show modal with resource details
                    showToast('Loading: ' + data.title, 'info');
                } catch (e) {
                    showToast('Error loading resource details', 'error');
                }
            }
        });
    };
    
    // Resource Grid Animation on Scroll
    (function() {
        const resourceCards = document.querySelectorAll('.resource-grid .resource-card');
        
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1 });
            
            resourceCards.forEach(card => observer.observe(card));
        }
    })();
    
    // Utility Functions
    function getCookie(name) {
        const value = `; ${document.cookie}`;
        const parts = value.split(`; ${name}=`);
        if (parts.length === 2) return parts.pop().split(';').shift();
        return null;
    }
    
    // Format File Size
    window.formatFileSize = function(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    };
    
    // Confirm Delete
    window.confirmDelete = function(message) {
        return confirm(message || 'Are you sure you want to delete this item?');
    };
    
    // Notifications
    function initNotifications() {
        const notificationBtn = document.getElementById('notificationBtn');
        const notificationDropdown = document.getElementById('notificationDropdown');
        
        if (!notificationBtn || !notificationDropdown) return;
        
        // Load notifications on page load
        loadNotifications();
        
        // Toggle dropdown
        notificationBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notificationDropdown.classList.toggle('active');
            // Close user dropdown if open
            const userDropdown = document.getElementById('userDropdown');
            if (userDropdown && userDropdown.classList.contains('show')) {
                userDropdown.classList.remove('show');
            }
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!notificationDropdown.contains(e.target) && !notificationBtn.contains(e.target)) {
                notificationDropdown.classList.remove('active');
            }
        });
    }
    
    // Switch notification tab
    window.switchNotificationTab = function(type) {
        loadNotifications(type);
    }
    
    // Load notifications from API
    function loadNotifications(type = 'all') {
        const notificationList = document.getElementById('notificationList');
        const notificationBadge = document.getElementById('notificationBadge');
        
        if (!notificationList) return;
        
        fetch('/api/notifications.php?action=list&type=' + type)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update badge
                    if (notificationBadge) {
                        notificationBadge.textContent = data.count;
                    }
                    
                    // Render notifications
                    const notifications = data.notifications || data.activities || [];
                    if (notifications && notifications.length > 0) {
                        notificationList.innerHTML = notifications.map(activity => {
                            const time = new Date(activity.created_at);
                            const timeAgo = getTimeAgo(time);
                            return `
                                <div class="notification-item" data-id="${activity.id}">
                                    <input type="checkbox" class="notification-checkbox" value="${activity.id}" onchange="toggleNotificationSelection(this)">
                                    <div class="notification-icon">
                                        <i class="fas fa-${getActivityIcon(activity.action)}"></i>
                                    </div>
                                    <div class="notification-content">
                                        <div class="notification-title">${activity.user_name || 'Guest'}</div>
                                        <div class="notification-desc">${activity.action}</div>
                                        <div class="notification-time">${timeAgo}</div>
                                    </div>
                                    <button class="delete-btn" onclick="deleteNotification(${activity.id})" title="Delete">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            `;
                        }).join('');
                    } else {
                        notificationList.innerHTML = `
                            <div class="notification-empty">
                                <i class="fas fa-bell-slash"></i>
                                <p>No recent activity</p>
                            </div>
                        `;
                    }
                }
            })
            .catch(error => console.error('Error loading notifications:', error));
    }
    
    // Toggle select all notifications
    window.toggleSelectAllNotifications = function() {
        const selectAll = document.getElementById('selectAllNotifications');
        const checkboxes = document.querySelectorAll('.notification-checkbox');
        
        checkboxes.forEach(cb => {
            cb.checked = selectAll.checked;
            if (selectAll.checked) {
                cb.closest('.notification-item').classList.add('selected');
            } else {
                cb.closest('.notification-item').classList.remove('selected');
            }
        });
        
        updateDeleteSelectedButton();
    };
    
    // Toggle individual notification selection
    window.toggleNotificationSelection = function(checkbox) {
        const item = checkbox.closest('.notification-item');
        if (checkbox.checked) {
            item.classList.add('selected');
        } else {
            item.classList.remove('selected');
        }
        
        // Update select all checkbox
        const selectAll = document.getElementById('selectAllNotifications');
        const checkboxes = document.querySelectorAll('.notification-checkbox');
        const checkedBoxes = document.querySelectorAll('.notification-checkbox:checked');
        
        if (checkedBoxes.length === checkboxes.length) {
            selectAll.checked = true;
        } else {
            selectAll.checked = false;
        }
        
        updateDeleteSelectedButton();
    };
    
    // Update delete selected button visibility
    function updateDeleteSelectedButton() {
        const deleteBtn = document.getElementById('deleteSelectedBtn');
        const checkedBoxes = document.querySelectorAll('.notification-checkbox:checked');
        
        if (deleteBtn) {
            deleteBtn.style.display = checkedBoxes.length > 0 ? 'inline' : 'none';
        }
    }
    
    // Delete individual notification
    window.deleteNotification = function(id) {
        if (!confirm('Delete this activity?')) return;
        
        const formData = new FormData();
        formData.append('id', id);
        
        fetch('/api/notifications.php?action=delete', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadNotifications();
                showToast('Activity deleted', 'success');
            } else {
                showToast(data.message || 'Failed to delete', 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting notification:', error);
            showToast('Failed to delete', 'error');
        });
    };
    
    // Delete selected notifications
    window.deleteSelectedNotifications = function() {
        const checkedBoxes = document.querySelectorAll('.notification-checkbox:checked');
        
        if (checkedBoxes.length === 0) {
            showToast('No activities selected', 'error');
            return;
        }
        
        if (!confirm(`Delete ${checkedBoxes.length} selected activities?`)) return;
        
        const ids = Array.from(checkedBoxes).map(cb => cb.value);
        const formData = new FormData();
        formData.append('ids', ids);
        
        fetch('/api/notifications.php?action=delete_multiple', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadNotifications();
                showToast('Activities deleted', 'success');
            } else {
                showToast(data.message || 'Failed to delete', 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting notifications:', error);
            showToast('Failed to delete', 'error');
        });
    };
    
    // Get activity icon based on action
    function getActivityIcon(action) {
        const icons = {
            'login': 'sign-in-alt',
            'logout': 'sign-out-alt',
            'upload': 'upload',
            'download': 'download',
            'view': 'eye',
            'delete': 'trash',
            'update': 'edit',
            'create': 'plus',
            'register': 'user-plus'
        };
        return icons[action.toLowerCase()] || 'bell';
    }
    
    // Get time ago string
    function getTimeAgo(date) {
        const now = new Date();
        const diff = now - date;
        const minutes = Math.floor(diff / 60000);
        const hours = Math.floor(diff / 3600000);
        const days = Math.floor(diff / 86400000);
        
        if (minutes < 1) return 'Just now';
        if (minutes < 60) return `${minutes}m ago`;
        if (hours < 24) return `${hours}h ago`;
        if (days < 7) return `${days}d ago`;
        return date.toLocaleDateString();
    }
    
    // Clear all notifications (admin only)
    window.clearAllNotifications = function() {
        if (!confirm('Are you sure you want to clear all activity logs?')) return;
        
        fetch('/api/notifications.php?action=clear')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadNotifications();
                    showToast('Activity log cleared', 'success');
                } else {
                    showToast(data.message || 'Failed to clear', 'error');
                }
            })
            .catch(error => {
                console.error('Error clearing notifications:', error);
                showToast('Failed to clear', 'error');
            });
    };
    
})();

// File upload progress handler
function handleUploadProgress(percent) {
    const progressBar = document.querySelector('.upload-progress .progress-bar');
    const progressText = document.querySelector('.upload-progress .progress-text');
    
    if (progressBar) {
        progressBar.style.width = percent + '%';
    }
    
    if (progressText) {
        progressText.textContent = percent + '%';
    }
}

// Initialize data tables
(function() {
    'use strict';
    
    const tables = document.querySelectorAll('.data-table');
    
    tables.forEach(table => {
        const searchInput = table.parentElement.querySelector('.table-search');
        
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase();
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(query) ? '' : 'none';
                });
            });
        }
    });
})();
