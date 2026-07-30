/* ============================================
   STUDENT SIDE - MOBILE NAVIGATION HANDLER
   ============================================ */

document.addEventListener('DOMContentLoaded', function() {
    // Create mobile toggle button if it doesn't exist
    const headerContent = document.querySelector('.header-content');
    const studentNav = document.querySelector('.student-nav');
    
    if (headerContent && studentNav) {
        // Check if toggle already exists
        let mobileToggle = document.querySelector('.mobile-nav-toggle');
        
        if (!mobileToggle) {
            // Create the toggle button
            mobileToggle = document.createElement('button');
            mobileToggle.className = 'mobile-nav-toggle';
            mobileToggle.setAttribute('aria-label', 'Toggle navigation menu');
            mobileToggle.setAttribute('aria-expanded', 'false');
            mobileToggle.innerHTML = '<i class="fas fa-bars"></i><i class="fas fa-times"></i>';
            
            // Insert before the nav
            headerContent.appendChild(mobileToggle);
        }
        
        // Toggle navigation
        mobileToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = studentNav.classList.toggle('active');
            mobileToggle.classList.toggle('active');
            document.body.classList.toggle('nav-open', isOpen);
            mobileToggle.setAttribute('aria-expanded', isOpen);
        });
        
        // Close nav when clicking on a link
        studentNav.querySelectorAll('.nav-link').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    studentNav.classList.remove('active');
                    mobileToggle.classList.remove('active');
                    document.body.classList.remove('nav-open');
                    mobileToggle.setAttribute('aria-expanded', 'false');
                }
            });
        });
        
        // Close nav when clicking outside
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768 && 
                studentNav.classList.contains('active') &&
                !studentNav.contains(e.target) && 
                !mobileToggle.contains(e.target)) {
                studentNav.classList.remove('active');
                mobileToggle.classList.remove('active');
                document.body.classList.remove('nav-open');
                mobileToggle.setAttribute('aria-expanded', 'false');
            }
        });
        
        // Close nav on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && studentNav.classList.contains('active')) {
                studentNav.classList.remove('active');
                mobileToggle.classList.remove('active');
                document.body.classList.remove('nav-open');
                mobileToggle.setAttribute('aria-expanded', 'false');
            }
        });
        
        // Handle window resize
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                if (window.innerWidth > 768) {
                    studentNav.classList.remove('active');
                    mobileToggle.classList.remove('active');
                    document.body.classList.remove('nav-open');
                    mobileToggle.setAttribute('aria-expanded', 'false');
                }
            }, 100);
        });
    }
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
        anchor.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            if (targetId !== '#') {
                const target = document.querySelector(targetId);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }
        });
    });
    
    // Add touch swipe to close menu
    let touchStartX = 0;
    let touchEndX = 0;
    
    document.addEventListener('touchstart', function(e) {
        touchStartX = e.changedTouches[0].screenX;
    }, { passive: true });
    
    document.addEventListener('touchend', function(e) {
        touchEndX = e.changedTouches[0].screenX;
        handleSwipe();
    }, { passive: true });
    
    function handleSwipe() {
        const swipeThreshold = 100;
        const studentNav = document.querySelector('.student-nav');
        const mobileToggle = document.querySelector('.mobile-nav-toggle');
        
        if (studentNav && studentNav.classList.contains('active')) {
            // Swipe right to close (since menu slides in from right)
            if (touchEndX - touchStartX > swipeThreshold) {
                studentNav.classList.remove('active');
                if (mobileToggle) {
                    mobileToggle.classList.remove('active');
                    mobileToggle.setAttribute('aria-expanded', 'false');
                }
                document.body.classList.remove('nav-open');
            }
        }
    }
});
