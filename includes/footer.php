<?php
/**
 * Dynamic Scrolling Landing Page Footer Template
 */
$footer_address = getSiteContent($pdo, 'contact', 'address', 'Bahirdar, Ethiopia, Poly (BIT) Campus');
$footer_phone = getSiteContent($pdo, 'contact', 'phone', '+251906321377');
$footer_email = getSiteContent($pdo, 'contact', 'email', 'aschaleadisu602@gmail.com');

// Fetch social media urls
$fb_url = '#';
$tw_url = '#';
$li_url = '#';
try {
    $settings_check = $pdo->query("SHOW TABLES LIKE 'settings'")->fetch();
    if ($settings_check) {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        
        $stmt->execute(['facebook_url']);
        $fb_url = $stmt->fetchColumn() ?: '#';

        $stmt->execute(['twitter_url']);
        $tw_url = $stmt->fetchColumn() ?: '#';

        $stmt->execute(['linkedin_url']);
        $li_url = $stmt->fetchColumn() ?: '#';
    }
} catch (PDOException $e) {
    // Ignore
}
?>
    </main>

    <!-- Footer Section -->
    <footer style="background-color: #1282c4; border-top: 1px solid #0e6fa8;" class="text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 md:py-16">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8 md:gap-12">
                <!-- Branding column -->
                <div class="space-y-5 md:col-span-2">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg overflow-hidden flex items-center justify-center">
                            <img src="<?php echo getBaseUrlPath(); ?>/public/assets/images/logo.jpg.png" alt="CE Dept Logo" class="w-full h-full object-contain">
                        </div>
                        <span class="text-white text-lg font-bold font-poppins tracking-wider">COMP ENG DEPT</span>
                    </div>
                    <p class="text-xs leading-relaxed max-w-sm font-light" style="color: #cce8f8;">
                        Pioneering computational sciences and architectural hardware research to nurture engineering leaders of tomorrow. Established in 1963.
                    </p>
                    <div class="flex gap-3 pt-2">
                        <a href="<?php echo htmlspecialchars($fb_url); ?>" class="w-8 h-8 rounded-lg flex items-center justify-center transition-all text-white hover:text-white" style="background-color: rgba(255,255,255,0.15);" onmouseover="this.style.backgroundColor='rgba(255,255,255,0.3)'" onmouseout="this.style.backgroundColor='rgba(255,255,255,0.15)'" target="_blank" aria-label="Facebook"><i class="bi bi-facebook text-sm"></i></a>
                        <a href="<?php echo htmlspecialchars($tw_url); ?>" class="w-8 h-8 rounded-lg flex items-center justify-center transition-all text-white hover:text-white" style="background-color: rgba(255,255,255,0.15);" onmouseover="this.style.backgroundColor='rgba(255,255,255,0.3)'" onmouseout="this.style.backgroundColor='rgba(255,255,255,0.15)'" target="_blank" aria-label="Twitter"><i class="bi bi-twitter text-sm"></i></a>
                        <a href="<?php echo htmlspecialchars($li_url); ?>" class="w-8 h-8 rounded-lg flex items-center justify-center transition-all text-white hover:text-white" style="background-color: rgba(255,255,255,0.15);" onmouseover="this.style.backgroundColor='rgba(255,255,255,0.3)'" onmouseout="this.style.backgroundColor='rgba(255,255,255,0.15)'" target="_blank" aria-label="LinkedIn"><i class="bi bi-linkedin text-sm"></i></a>
                        <a href="https://t.me/How_b21" class="w-8 h-8 rounded-lg flex items-center justify-center transition-all text-white hover:text-white" style="background-color: rgba(255,255,255,0.15);" onmouseover="this.style.backgroundColor='rgba(255,255,255,0.3)'" onmouseout="this.style.backgroundColor='rgba(255,255,255,0.15)'" target="_blank" aria-label="Telegram"><i class="bi bi-telegram text-sm"></i></a>
                        <a href="https://instagram.com/p_b21a27" class="w-8 h-8 rounded-lg flex items-center justify-center transition-all text-white hover:text-white" style="background-color: rgba(255,255,255,0.15);" onmouseover="this.style.backgroundColor='rgba(255,255,255,0.3)'" onmouseout="this.style.backgroundColor='rgba(255,255,255,0.15)'" target="_blank" aria-label="Instagram"><i class="bi bi-instagram text-sm"></i></a>
                    </div>
                </div>

                <!-- Navigation Quick Links -->
                <div class="space-y-4">
                    <h4 class="text-white text-xs font-semibold uppercase tracking-wider">Site Sections</h4>
                    <ul class="space-y-2 text-xs font-light" style="color: #cce8f8;">
                        <li><a href="index.php#home" class="hover:text-white hover:underline transition-all" style="color: #cce8f8;">Home</a></li>
                        <li><a href="index.php#about" class="hover:text-white hover:underline transition-all" style="color: #cce8f8;">About Vision</a></li>
                        <li><a href="index.php#programs" class="hover:text-white hover:underline transition-all" style="color: #cce8f8;">Programs</a></li>
                        <li><a href="index.php#faculty" class="hover:text-white hover:underline transition-all" style="color: #cce8f8;">Faculty Directory</a></li>
                        <li><a href="index.php#gallery" class="hover:text-white hover:underline transition-all" style="color: #cce8f8;">Media Library</a></li>
                        <li><a href="index.php#contact" class="hover:text-white hover:underline transition-all" style="color: #cce8f8;">Contact Us</a></li>
                    </ul>
                </div>

                <!-- Contact column -->
                <div class="space-y-4">
                    <h4 class="text-white text-xs font-semibold uppercase tracking-wider">Contact Info</h4>
                    <ul class="space-y-3.5 text-xs font-light" style="color: #cce8f8;">
                        <li class="flex items-start gap-2.5">
                            <i class="bi bi-geo-alt text-sm mt-0.5" style="color: #ffd700;"></i>
                            <span><?php echo htmlspecialchars($footer_address); ?></span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <i class="bi bi-telephone text-sm" style="color: #90ee90;"></i>
                            <span><?php echo htmlspecialchars($footer_phone); ?></span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <i class="bi bi-envelope text-sm" style="color: #add8e6;"></i>
                            <a href="mailto:<?php echo htmlspecialchars($footer_email); ?>" class="hover:text-white transition-all" style="color: #cce8f8;"><?php echo htmlspecialchars($footer_email); ?></a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Bottom footer -->
            <div class="mt-12 pt-8 text-center text-xs font-light" style="border-top: 1px solid rgba(255,255,255,0.2); color: #cce8f8;">
                <p>&copy; <?php echo date('Y'); ?> Computer Engineering Department. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Gallery Lightbox Modal Component -->
    <div id="gallery-lightbox" class="fixed inset-0 z-50 bg-black/95 backdrop-blur-md hidden items-center justify-center p-4">
        <button type="button" id="close-lightbox" class="absolute top-6 right-6 text-white text-3xl hover:text-slate-300 focus:outline-none" aria-label="Close Lightbox">
            <i class="bi bi-x-lg"></i>
        </button>
        <div class="max-w-4xl max-h-[80vh] flex items-center justify-center relative">
            <img id="lightbox-img" class="max-w-full max-h-[75vh] object-contain rounded-2xl hidden" src="" alt="Lightbox View">
            <video id="lightbox-video" class="max-w-full max-h-[75vh] rounded-2xl hidden" controls src=""></video>
        </div>
    </div>

    <!-- AOS (Animate On Scroll) Library JS -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // For automated screenshots: scroll instantly to target section
            const urlParams = new URLSearchParams(window.location.search);
            const scrollToSection = urlParams.get('scroll');
            if (scrollToSection) {
                const target = document.getElementById(scrollToSection);
                if (target) {
                    document.documentElement.style.scrollBehavior = 'auto';
                    target.scrollIntoView();
                }
            }

            // Initialize Scroll Entrance Animations
            AOS.init({
                duration: <?php echo isset($_GET['instant']) ? 0 : 600; ?>,
                easing: 'ease-out',
                once: true,
                disable: <?php echo isset($_GET['instant']) ? 'true' : 'false'; ?>
            });

            // Navbar Scroll Background Transition
            window.addEventListener('scroll', function() {
                const navbar = document.getElementById('main-navbar');
                if (navbar) {
                    const isDark = document.documentElement.classList.contains('dark');
                    if (window.scrollY > 50) {
                        navbar.classList.remove('bg-transparent', 'border-transparent', 'py-4');
                        if (isDark) {
                            navbar.classList.add('bg-slate-950/90', 'glass-nav', 'border-slate-900', 'shadow-xl', 'py-2');
                            navbar.classList.remove('bg-white/90', 'border-slate-200');
                        } else {
                            navbar.classList.add('bg-white/90', 'glass-nav', 'border-slate-200', 'shadow-xl', 'py-2');
                            navbar.classList.remove('bg-slate-950/90', 'border-slate-900');
                        }
                    } else {
                        navbar.classList.add('bg-transparent', 'border-transparent', 'py-4');
                        navbar.classList.remove('bg-slate-950/90', 'bg-white/90', 'glass-nav', 'border-slate-900', 'border-slate-200', 'shadow-xl', 'py-2');
                    }
                }
            });

            // Intersection Observer: Scroll Anchor Highlighting
            const sections = document.querySelectorAll('section[id]');
            const navLinks = document.querySelectorAll('.nav-link');
            
            const obsOptions = {
                root: null,
                threshold: 0.25,
                rootMargin: "0px"
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const activeId = entry.target.getAttribute('id');
                        navLinks.forEach(link => {
                            const href = link.getAttribute('href');
                            if (href.includes('#' + activeId)) {
                                link.classList.add('text-primary', 'font-bold');
                                link.classList.remove('text-slate-400', 'text-slate-500', 'text-slate-600');
                            } else {
                                link.classList.remove('text-primary', 'font-bold');
                                const isDark = document.documentElement.classList.contains('dark');
                                link.classList.add(isDark ? 'text-slate-400' : 'text-slate-600');
                            }
                        });
                    }
                });
            }, obsOptions);

            sections.forEach(section => observer.observe(section));
        });

        // Lightbox Trigger Functions
        function openLightbox(path, type) {
            const lightbox = document.getElementById('gallery-lightbox');
            const img = document.getElementById('lightbox-img');
            const video = document.getElementById('lightbox-video');
            
            img.classList.add('hidden');
            video.classList.add('hidden');
            video.pause();
            
            if (type === 'image') {
                img.src = path;
                img.classList.remove('hidden');
            } else if (type === 'video') {
                video.src = path;
                video.classList.remove('hidden');
                video.play();
            }
            
            lightbox.classList.remove('hidden');
            lightbox.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        // Close Lightbox listeners
        const closeBtn = document.getElementById('close-lightbox');
        const lightboxEl = document.getElementById('gallery-lightbox');
        
        if (closeBtn) {
            closeBtn.addEventListener('click', closeLightboxFn);
        }
        if (lightboxEl) {
            lightboxEl.addEventListener('click', function(e) {
                if (e.target === lightboxEl) {
                    closeLightboxFn();
                }
            });
        }

        function closeLightboxFn() {
            const lightbox = document.getElementById('gallery-lightbox');
            const video = document.getElementById('lightbox-video');
            if (video) video.pause();
            if (lightbox) {
                lightbox.classList.add('hidden');
                lightbox.classList.remove('flex');
            }
            document.body.classList.remove('overflow-hidden');
        }
    </script>
</body>
</html>
