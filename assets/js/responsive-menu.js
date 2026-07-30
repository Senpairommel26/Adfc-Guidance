/**
 * Responsive Mobile Menu Handler
 * Handles sidebar toggle functionality for mobile devices
 * Works with admin, senior counselor, and general counselor layouts
 */

(function() {
    'use strict';
    
    // Wait for DOM to be ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initResponsiveMenu);
    } else {
        initResponsiveMenu();
    }
    
    function initResponsiveMenu() {
        const sidebar = document.querySelector('.sidebar');
        if (!sidebar) return; // No sidebar on this page
        
        // Create mobile menu toggle button if it doesn't exist
        let mobileToggle = document.querySelector('.mobile-menu-toggle');
        if (!mobileToggle) {
            mobileToggle = createMobileToggle();
            document.body.appendChild(mobileToggle);
        }
        
        // Add click handler to toggle button
        mobileToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleSidebar();
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                const isClickInsideSidebar = sidebar.contains(e.target);
                const isClickOnToggle = mobileToggle.contains(e.target);
                
                if (!isClickInsideSidebar && !isClickOnToggle && sidebar.classList.contains('active')) {
                    closeSidebar();
                }
            }
        });
        
        // Handle window resize
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                if (window.innerWidth > 768) {
                    // Remove mobile classes when switching to desktop
                    sidebar.classList.remove('active');
                    document.body.classList.remove('sidebar-open');
                }
            }, 250);
        });
        
        // Close sidebar when pressing Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar.classList.contains('active')) {
                closeSidebar();
            }
        });
    }
    
    function createMobileToggle() {
        const button = document.createElement('button');
        button.className = 'mobile-menu-toggle';
        button.setAttribute('aria-label', 'Toggle navigation menu');
        button.innerHTML = '<i class="fas fa-bars"></i>';
        return button;
    }
    
    function toggleSidebar() {
        const sidebar = document.querySelector('.sidebar');
        const isActive = sidebar.classList.toggle('active');
        
        if (isActive) {
            document.body.classList.add('sidebar-open');
            // Change icon to close
            document.querySelector('.mobile-menu-toggle i').className = 'fas fa-times';
        } else {
            document.body.classList.remove('sidebar-open');
            // Change icon to bars
            document.querySelector('.mobile-menu-toggle i').className = 'fas fa-bars';
        }
    }
    
    function closeSidebar() {
        const sidebar = document.querySelector('.sidebar');
        sidebar.classList.remove('active');
        document.body.classList.remove('sidebar-open');
        document.querySelector('.mobile-menu-toggle i').className = 'fas fa-bars';
    }
    
    /**
     * Student Navigation Toggle (for student pages without sidebar)
     */
    function initStudentNav() {
        const navToggle = document.querySelector('.mobile-nav-toggle');
        const studentNav = document.querySelector('.student-nav');
        
        if (!navToggle || !studentNav) return;
        
        navToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            studentNav.classList.toggle('active');
            
            // Update icon
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = studentNav.classList.contains('active') 
                    ? 'fas fa-times' 
                    : 'fas fa-bars';
            }
        });
        
        // Close when clicking outside
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                const isClickInsideNav = studentNav.contains(e.target);
                const isClickOnToggle = navToggle.contains(e.target);
                
                if (!isClickInsideNav && !isClickOnToggle && studentNav.classList.contains('active')) {
                    studentNav.classList.remove('active');
                    const icon = navToggle.querySelector('i');
                    if (icon) icon.className = 'fas fa-bars';
                }
            }
        });
        
        // Close on resize to desktop
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                studentNav.classList.remove('active');
            }
        });
    }
    
    // Initialize student nav if present
    initStudentNav();
    
})();
