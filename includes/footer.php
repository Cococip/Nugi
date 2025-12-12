            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Add ripple effect to buttons
        document.querySelectorAll('.btn, .stat-card-genz, .quick-action-genz').forEach(element => {
            element.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple-effect');
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });
        
        // Add magnetic effect to cards
        document.querySelectorAll('.stat-card-genz, .quick-action-genz, .recipe-card-genz').forEach(card => {
            card.addEventListener('mousemove', function(e) {
                const rect = this.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;
                
                const moveX = (x - centerX) / 10;
                const moveY = (y - centerY) / 10;
                
                this.style.transform = `translateY(-4px) translate(${moveX}px, ${moveY}px)`;
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = '';
            });
        });
        
        // Number counter animation
        function animateValue(element, start, end, duration) {
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                const current = Math.floor(progress * (end - start) + start);
                element.textContent = current.toLocaleString('id-ID');
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            };
            window.requestAnimationFrame(step);
        }
        
        // Animate stat values on load
        document.querySelectorAll('.stat-value').forEach(element => {
            const finalValue = parseInt(element.textContent.replace(/,/g, ''));
            if (!isNaN(finalValue) && finalValue > 0) {
                element.textContent = '0';
                setTimeout(() => {
                    animateValue(element, 0, finalValue, 1500);
                }, 300);
            }
        });
    </script>
    
    <style>
        .ripple-effect {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: ripple 0.6s ease-out;
            pointer-events: none;
        }
        
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
    </style>
    
    <script>
        // Auto-dismiss alerts
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Theme toggle with smooth transition
        (function() {
            var key = 'theme';
            var stored = localStorage.getItem(key);
            var preferredDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            var theme = stored ? stored : (preferredDark ? 'dark' : 'light');
            
            var apply = function(t) {
                document.documentElement.style.transition = 'background-color 0.3s ease, color 0.3s ease';
                document.documentElement.setAttribute('data-theme', t);
                var icon = document.getElementById('themeToggleIcon');
                if (icon) {
                    icon.className = t === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
                }
            };
            
            apply(theme);
            
            var btn = document.getElementById('themeToggle');
            if (btn) {
                btn.addEventListener('click', function() {
                    theme = theme === 'dark' ? 'light' : 'dark';
                    localStorage.setItem(key, theme);
                    apply(theme);
                });
            }
            
            // Listen for system theme changes
            if (window.matchMedia) {
                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
                    if (!localStorage.getItem(key)) {
                        apply(e.matches ? 'dark' : 'light');
                    }
                });
            }
        })();
        
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const href = this.getAttribute('href');
                if (href !== '#' && href.length > 1) {
                    e.preventDefault();
                    const target = document.querySelector(href);
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                }
            });
        });
        
        // Add loading state to forms
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.disabled = true;
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<span class="loading me-2"></span>Memproses...';
                    
                    // Re-enable after 10 seconds as fallback
                    setTimeout(() => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                    }, 10000);
                }
            });
        });
        
        // Mobile menu close on link click
        if (window.innerWidth <= 991) {
            document.querySelectorAll('.navbar-nav .nav-link').forEach(link => {
                link.addEventListener('click', function() {
                    const navbar = document.getElementById('navbarNav');
                    if (navbar && navbar.classList.contains('show')) {
                        const bsCollapse = bootstrap.Collapse.getInstance(navbar);
                        if (bsCollapse) {
                            bsCollapse.hide();
                        }
                    }
                });
            });
        }
        
        // Add intersection observer for fade-in animations
        if ('IntersectionObserver' in window) {
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };
            
            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);
            
            document.querySelectorAll('.card, .stat-card').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(el);
            });
        }
        
        // Horizontal Navigation Menu Toggle
        (function() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const horizontalMenu = document.getElementById('horizontalNavMenu');
            const menuKey = 'horizontalMenuVisible';
            
            // Check localStorage for menu state (default: false/hidden)
            const isVisible = localStorage.getItem(menuKey) === 'true';
            
            function toggleHorizontalMenu() {
                if (!horizontalMenu) return;
                
                const isHidden = horizontalMenu.classList.contains('menu-hidden');
                
                if (isHidden) {
                    // Show menu
                    horizontalMenu.classList.remove('menu-hidden');
                    horizontalMenu.classList.add('menu-visible');
                    localStorage.setItem(menuKey, 'true');
                    if (sidebarToggle) sidebarToggle.classList.add('active');
                } else {
                    // Hide menu
                    horizontalMenu.classList.remove('menu-visible');
                    horizontalMenu.classList.add('menu-hidden');
                    localStorage.setItem(menuKey, 'false');
                    if (sidebarToggle) sidebarToggle.classList.remove('active');
                }
            }
            
            // Initialize menu state on page load
            if (horizontalMenu) {
                if (isVisible) {
                    horizontalMenu.classList.remove('menu-hidden');
                    horizontalMenu.classList.add('menu-visible');
                    if (sidebarToggle) sidebarToggle.classList.add('active');
                } else {
                    // Default: hidden
                    horizontalMenu.classList.remove('menu-visible');
                    horizontalMenu.classList.add('menu-hidden');
                    if (sidebarToggle) sidebarToggle.classList.remove('active');
                }
            }
            
            // Add click event listener
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    toggleHorizontalMenu();
                });
            }
            
            // Close menu when clicking outside
            document.addEventListener('click', function(e) {
                if (horizontalMenu && sidebarToggle) {
                    const isClickInsideMenu = horizontalMenu.contains(e.target);
                    const isClickOnToggle = sidebarToggle.contains(e.target);
                    
                    if (!isClickInsideMenu && !isClickOnToggle && horizontalMenu.classList.contains('menu-visible')) {
                        horizontalMenu.classList.remove('menu-visible');
                        horizontalMenu.classList.add('menu-hidden');
                        sidebarToggle.classList.remove('active');
                        localStorage.setItem(menuKey, 'false');
                    }
                }
            });
            
            // Close menu when clicking on menu link
            if (horizontalMenu) {
                const menuLinks = horizontalMenu.querySelectorAll('.horizontal-nav-link');
                menuLinks.forEach(link => {
                    link.addEventListener('click', function() {
                        setTimeout(function() {
                            horizontalMenu.classList.remove('menu-visible');
                            horizontalMenu.classList.add('menu-hidden');
                            if (sidebarToggle) sidebarToggle.classList.remove('active');
                            localStorage.setItem(menuKey, 'false');
                        }, 300);
                    });
                });
            }
        })();
    </script>
</body>
</html>











