<?php
/**
 * Dynamic Consolidated Single-Page Portal Site
 */
$page_title = "Home";
require_once __DIR__ . '/../includes/header.php';

// Conditional AOS attributes for screenshots
$aos_fade = isset($_GET['instant']) ? '' : 'data-aos="fade-up"';
$aos_left = isset($_GET['instant']) ? '' : 'data-aos="fade-left"';
$aos_right = isset($_GET['instant']) ? '' : 'data-aos="fade-right"';


// -------------------------------------------------------------------------
// 1. DATABASE QUERIES FOR ALL SECTIONS
// -------------------------------------------------------------------------

// A. Hero content
$hero_title = getSiteContent($pdo, 'home', 'hero_title', 'Department of Computer Engineering');
$hero_subtitle = getSiteContent($pdo, 'home', 'hero_subtitle', 'Pioneering computational innovations and structural academic excellence.');

// B. About content
$about_history = getSiteContent($pdo, 'about', 'history', '<p>Established in 1995, our department has been at the forefront of engineering education.</p>');
$about_vision = getSiteContent($pdo, 'about', 'vision', '<p>To be a global center of excellence in computer systems research and learning.</p>');
$about_mission = getSiteContent($pdo, 'about', 'mission', '<p>To empower graduates with computing proficiency and ethical values.</p>');
$about_hod = getSiteContent($pdo, 'about', 'hod_message', '<p>Welcome. We invite you to join our journey of digital innovation and research.</p>');

// C. Programs list
try {
    $prog_stmt = $pdo->query("SELECT * FROM programs ORDER BY id ASC");
    $programs = $prog_stmt->fetchAll();
} catch (PDOException $e) {
    $programs = [];
}

// D. Faculty directory
try {
    $fac_stmt = $pdo->query("
        SELECT f.*, u.name, u.email, u.profile_photo 
        FROM faculty f 
        JOIN users u ON f.user_id = u.id 
        ORDER BY f.id ASC
    ");
    $faculty = $fac_stmt->fetchAll();
} catch (PDOException $e) {
    $faculty = [];
}

// E. Public gallery — only items explicitly set as gallery type AND approved
try {
    $med_stmt = $pdo->query("
        SELECT * FROM media 
        WHERE owner_type = 'gallery' AND status = 'approved'
        ORDER BY id DESC
    ");
    $gallery = $med_stmt->fetchAll();
} catch (PDOException $e) {
    $gallery = [];
}

// F. Dynamic counts for Hero Stats
$count_students = 0;
$count_faculty = 0;
$count_courses = 0;
try {
    $count_students = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $count_faculty = (int)$pdo->query("SELECT COUNT(*) FROM faculty")->fetchColumn();
    $count_courses = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
} catch (PDOException $e) {
    // Fallbacks
}
$count_years = date('Y') - 1995;

// G. Events and Announcements (Combined Timeline)
$timeline = [];

// H. Contact info (used in contact section before footer.php is included)
$footer_address = getSiteContent($pdo, 'contact', 'address', 'Bahirdar, Ethiopia, Poly (BIT) Campus');
$footer_phone   = getSiteContent($pdo, 'contact', 'phone',   '+251906321377');
$footer_email   = getSiteContent($pdo, 'contact', 'email',   'aschaleadisu602@gmail.com');
$contact_map    = getSiteContent($pdo, 'contact', 'map_url', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d31601.82!2d39.6823!3d11.3167!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x163e53c0c58e9b4d%3A0x1ab79b68c07d3b5b!2sHaik%2C%20Ethiopia!5e1!3m2!1sen!2set!4v1700000000000!5m2!1sen!2set');
$hod_name       = getSiteContent($pdo, 'about', 'hod_name', 'Prof. Charles Babbage');
try {
    // Fetch upcoming events
    $evt_stmt = $pdo->query("SELECT 'event' as type, title, description as content, event_date as date_val, id FROM events ORDER BY event_date DESC LIMIT 5");
    $events = $evt_stmt->fetchAll();
    foreach ($events as $evt) {
        $timeline[] = [
            'type' => 'event',
            'title' => $evt['title'],
            'content' => $evt['content'],
            'date' => $evt['date_val'],
            'badge_color' => 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30',
            'border_color' => 'border-indigo-500'
        ];
    }

    // Fetch announcements
    $ann_stmt = $pdo->query("SELECT 'announcement' as type, title, content, created_at as date_val, id FROM announcements WHERE is_public = 1 ORDER BY created_at DESC LIMIT 5");
    $announcements = $ann_stmt->fetchAll();
    foreach ($announcements as $ann) {
        $timeline[] = [
            'type' => 'announcement',
            'title' => $ann['title'],
            'content' => $ann['content'],
            'date' => $ann['date_val'],
            'badge_color' => 'bg-amber-500/20 text-amber-300 border-amber-500/30',
            'border_color' => 'border-amber-500'
        ];
    }

    // Sort timeline by date descending
    usort($timeline, function($a, $b) {
        return strcmp($b['date'], $a['date']);
    });
    
    // Slice to top 6 items
    $timeline = array_slice($timeline, 0, 6);
} catch (PDOException $e) {
    // Ignore
}
?>

<!-- 1. HERO SECTION -->
<section id="home" class="relative <?php echo isset($_GET['instant']) ? 'min-h-[750px]' : 'min-h-screen'; ?> flex items-center pt-20 overflow-hidden bg-slate-100 dark:bg-slate-950">
    <!-- Animated background mesh -->
    <div class="absolute inset-0 z-0 opacity-10 dark:opacity-20 bg-[linear-gradient(to_right,#94a3b8_1px,transparent_1px),linear-gradient(to_bottom,#94a3b8_1px,transparent_1px)] dark:bg-[linear-gradient(to_right,#1e293b_1px,transparent_1px),linear-gradient(to_bottom,#1e293b_1px,transparent_1px)] [background-size:4rem_4rem]"></div>
    
    <!-- Self-sliding background carousel images -->
    <div class="absolute inset-0 z-0">
        <div class="absolute inset-0 bg-cover bg-center transition-opacity duration-1000 opacity-60" id="hero-slide-1" style="background-image: url('https://images.unsplash.com/photo-1573164713988-8665fc963095?auto=format&fit=crop&w=1920&q=80');"></div>
        <div class="absolute inset-0 bg-cover bg-center transition-opacity duration-1000 opacity-0" id="hero-slide-2" style="background-image: url('https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1920&q=80');"></div>
        <div class="absolute inset-0 bg-cover bg-center transition-opacity duration-1000 opacity-0" id="hero-slide-3" style="background-image: url('https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=1920&q=80');"></div>
        <div class="absolute inset-0 bg-cover bg-center transition-opacity duration-1000 opacity-0" id="hero-slide-4" style="background-image: url('https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=1920&q=80');"></div>
        <!-- Gradient overlay — dark enough in light mode to keep text readable over the image -->
        <div class="absolute inset-0 bg-gradient-to-b from-white/70 via-white/50 to-white/80 dark:from-slate-950/90 dark:via-slate-950/80 dark:to-slate-950 backdrop-blur-[1px]"></div>
    </div>

    <!-- Glowing ambient circles -->
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-primary/20 rounded-full blur-3xl animate-pulse z-0"></div>
    <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-sky-500/10 rounded-full blur-3xl animate-pulse z-0"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 w-full py-12 sm:py-20 flex flex-col justify-between min-h-[calc(100vh-5rem)]">
        <!-- Hero main info -->
        <div class="max-w-3xl space-y-6 pt-10">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border border-indigo-500/35 bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 text-xs font-semibold tracking-wide uppercase font-poppins">
                <i class="bi bi-cpu animate-spin" style="animation-duration: 4s;"></i> Dynamic Computing Platform
            </div>
            
            <h1 class="text-4xl sm:text-7xl font-extrabold tracking-tight leading-tight text-slate-900 dark:text-white font-poppins">
                Shape the Future of <br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500 dark:from-indigo-400 dark:via-sky-400 dark:to-emerald-400" id="typing-text"></span>
                <span class="text-indigo-500 dark:text-indigo-400 animate-pulse font-light">|</span>
            </h1>
            
            <p class="text-base sm:text-lg text-slate-600 dark:text-slate-400 font-light leading-relaxed max-w-xl">
                <?php echo htmlspecialchars($hero_title); ?> — <?php echo htmlspecialchars($hero_subtitle); ?>
            </p>

            <div class="flex flex-col sm:flex-row items-center gap-4 pt-4">
                <a href="#programs" class="w-full sm:w-auto px-8 py-3.5 rounded-full font-semibold text-white bg-gradient-to-r from-indigo-500 via-purple-500 to-sky-500 hover:brightness-110 transition-all shadow-lg shadow-indigo-500/20 transform hover:-translate-y-0.5 text-center text-xs uppercase tracking-wider">Explore Programs</a>
                <button type="button" onclick="openAuthModal('login')" class="btn-hover-fuchsia w-full sm:w-auto px-8 py-3.5 rounded-full font-semibold text-amber-900 bg-gradient-to-r from-yellow-400 via-amber-400 to-yellow-500 hover:brightness-110 transition-all shadow-lg shadow-amber-400/30 transform hover:-translate-y-0.5 border border-amber-300/50 text-center text-xs uppercase tracking-wider">Access Portal</button>
            </div>
        </div>

        <!-- Animated stat counters in view -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-5 pt-20" id="stat-counters-section">

            <!-- Card 1 — GREEN: Active Students -->
            <div class="stat-glass-card stat-green text-center p-6 rounded-2xl"
                 style="background: rgba(16,185,129,0.07);
                        backdrop-filter: blur(16px) saturate(150%);
                        -webkit-backdrop-filter: blur(16px) saturate(150%);
                        border-top: 1px solid rgba(110,231,183,0.50);
                        border-left: 1px solid rgba(110,231,183,0.30);
                        border-right: 1px solid rgba(16,185,129,0.18);
                        border-bottom: 1px solid rgba(16,185,129,0.18);
                        border-radius: 16px;
                        box-shadow: 0 2px 0 0 rgba(110,231,183,0.60) inset,
                                    0 8px 32px rgba(0,0,0,0.40),
                                    0 4px 24px rgba(16,185,129,0.22),
                                    0 0 0 1px rgba(16,185,129,0.12);
                        transition: transform 0.35s ease, box-shadow 0.35s ease, border-color 0.35s ease;">
                <div class="text-[34px] font-extrabold leading-none font-poppins"
                     id="counter-students"
                     data-target="<?php echo $count_students ?: 320; ?>"
                     style="background: linear-gradient(180deg,#6ee7b7,#10b981);
                            -webkit-background-clip: text; background-clip: text; color: transparent;">0</div>
                <div class="mt-2 text-xs font-semibold uppercase tracking-[1.5px]" style="color:#cbd5e1;">Active Students</div>
            </div>

            <!-- Card 2 — BLUE: Expert Faculty -->
            <div class="stat-glass-card stat-blue text-center p-6 rounded-2xl"
                 style="background: rgba(56,145,255,0.07);
                        backdrop-filter: blur(16px) saturate(150%);
                        -webkit-backdrop-filter: blur(16px) saturate(150%);
                        border-top: 1px solid rgba(147,197,253,0.50);
                        border-left: 1px solid rgba(147,197,253,0.30);
                        border-right: 1px solid rgba(59,130,246,0.18);
                        border-bottom: 1px solid rgba(59,130,246,0.18);
                        border-radius: 16px;
                        box-shadow: 0 2px 0 0 rgba(147,197,253,0.60) inset,
                                    0 8px 32px rgba(0,0,0,0.40),
                                    0 4px 24px rgba(56,145,255,0.22),
                                    0 0 0 1px rgba(59,130,246,0.12);
                        transition: transform 0.35s ease, box-shadow 0.35s ease, border-color 0.35s ease;">
                <div class="text-[34px] font-extrabold leading-none font-poppins"
                     id="counter-faculty"
                     data-target="<?php echo $count_faculty ?: 24; ?>"
                     style="background: linear-gradient(180deg,#93c5fd,#3b82f6);
                            -webkit-background-clip: text; background-clip: text; color: transparent;">0</div>
                <div class="mt-2 text-xs font-semibold uppercase tracking-[1.5px]" style="color:#cbd5e1;">Expert Faculty</div>
            </div>

            <!-- Card 3 — PURPLE: Syllabus Courses -->
            <div class="stat-glass-card stat-purple text-center p-6 rounded-2xl"
                 style="background: rgba(168,85,247,0.07);
                        backdrop-filter: blur(16px) saturate(150%);
                        -webkit-backdrop-filter: blur(16px) saturate(150%);
                        border-top: 1px solid rgba(216,180,254,0.50);
                        border-left: 1px solid rgba(216,180,254,0.30);
                        border-right: 1px solid rgba(168,85,247,0.18);
                        border-bottom: 1px solid rgba(168,85,247,0.18);
                        border-radius: 16px;
                        box-shadow: 0 2px 0 0 rgba(216,180,254,0.60) inset,
                                    0 8px 32px rgba(0,0,0,0.40),
                                    0 4px 24px rgba(168,85,247,0.22),
                                    0 0 0 1px rgba(168,85,247,0.12);
                        transition: transform 0.35s ease, box-shadow 0.35s ease, border-color 0.35s ease;">
                <div class="text-[34px] font-extrabold leading-none font-poppins"
                     id="counter-courses"
                     data-target="<?php echo $count_courses ?: 42; ?>"
                     style="background: linear-gradient(180deg,#d8b4fe,#a855f7);
                            -webkit-background-clip: text; background-clip: text; color: transparent;">0</div>
                <div class="mt-2 text-xs font-semibold uppercase tracking-[1.5px]" style="color:#cbd5e1;">Syllabus Courses</div>
            </div>

            <!-- Card 4 — GOLD: Years of Legacy -->
            <div class="stat-glass-card stat-gold text-center p-6 rounded-2xl"
                 style="background: rgba(245,179,1,0.07);
                        backdrop-filter: blur(16px) saturate(150%);
                        -webkit-backdrop-filter: blur(16px) saturate(150%);
                        border-top: 1px solid rgba(253,211,92,0.55);
                        border-left: 1px solid rgba(253,211,92,0.32);
                        border-right: 1px solid rgba(245,179,1,0.18);
                        border-bottom: 1px solid rgba(245,179,1,0.18);
                        border-radius: 16px;
                        box-shadow: 0 2px 0 0 rgba(253,211,92,0.65) inset,
                                    0 8px 32px rgba(0,0,0,0.40),
                                    0 4px 24px rgba(245,179,1,0.24),
                                    0 0 0 1px rgba(245,179,1,0.14);
                        transition: transform 0.35s ease, box-shadow 0.35s ease, border-color 0.35s ease;">
                <div class="text-[34px] font-extrabold leading-none font-poppins"
                     id="counter-years"
                     data-target="<?php echo $count_years ?: 31; ?>"
                     style="background: linear-gradient(180deg,#ffd35c,#f5b301);
                            -webkit-background-clip: text; background-clip: text; color: transparent;">0</div>
                <div class="mt-2 text-xs font-semibold uppercase tracking-[1.5px]" style="color:#cbd5e1;">Years of Legacy</div>
            </div>

        </div>

        <!-- Scroll down indicator -->
        <div class="flex justify-center pt-8">
            <a href="#about" aria-label="Scroll down to About section" class="text-slate-500 dark:text-slate-400 hover:text-primary dark:hover:text-white transition-colors animate-bounce text-xl">
                <i class="bi bi-chevron-down"></i>
            </a>
        </div>
    </div>

    <!-- Wave divider SVG -->
    <div class="absolute bottom-0 left-0 w-full overflow-hidden leading-none z-10 translate-y-px">
        <svg viewBox="0 0 1200 120" preserveAspectRatio="none" class="relative block w-full h-[60px] text-white dark:text-slate-900 fill-current">
            <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V120H0V0C26.9,8.75,57.05,18.3,86.73,26.83,141.43,42.5,199,50.7,256.82,53.22A428.18,428.18,0,0,0,321.39,56.44Z"></path>
        </svg>
    </div>
</section>

<!-- Self-Sliding Carousel & Typing Script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // 1. Sliding Background Carousel
        let currentSlide = 1;
        const totalSlides = 4;
        
        setInterval(() => {
            const currentEl = document.getElementById('hero-slide-' + currentSlide);
            if (currentEl) {
                currentEl.classList.remove('opacity-60');
                currentEl.classList.add('opacity-0');
            }
            
            currentSlide = (currentSlide % totalSlides) + 1;
            
            const nextEl = document.getElementById('hero-slide-' + currentSlide);
            if (nextEl) {
                nextEl.classList.remove('opacity-0');
                nextEl.classList.add('opacity-60');
            }
        }, 5000);

        // 2. Self-Typing specialty phrases
        const words = [
            "Software Engineering", 
            "Artificial Intelligence", 
            "Embedded Systems & IoT", 
            "VLSI Design & Hardware", 
            "Quantum Computing"
        ];
        
        let wordIndex = 0;
        let charIndex = 0;
        let isDeleting = false;
        const typingEl = document.getElementById('typing-text');
        
        function type() {
            if (!typingEl) return;
            const currentWord = words[wordIndex];
            
            if (isDeleting) {
                typingEl.textContent = currentWord.substring(0, charIndex - 1);
                charIndex--;
            } else {
                typingEl.textContent = currentWord.substring(0, charIndex + 1);
                charIndex++;
            }
            
            let speed = isDeleting ? 40 : 80;
            
            if (!isDeleting && charIndex === currentWord.length) {
                speed = 2000; // Pause at end of word
                isDeleting = true;
            } else if (isDeleting && charIndex === 0) {
                isDeleting = false;
                wordIndex = (wordIndex + 1) % words.length;
                speed = 400; // Pause before typing next word
            }
            
            setTimeout(type, speed);
        }
        
        setTimeout(type, 1000);

        // 3. Stats Counter Animation on Scroll
        const counters = document.querySelectorAll('#stat-counters-section [id^="counter-"]');
        const countersSection = document.getElementById('stat-counters-section');
        let animated = false;

        const countUp = () => {
            counters.forEach(counter => {
                const target = +counter.getAttribute('data-target');
                const speed = 1000 / target; // Total duration 1 second
                let current = 0;

                const updateCount = () => {
                    current++;
                    counter.textContent = current;
                    if (current < target) {
                        setTimeout(updateCount, speed);
                    } else {
                        counter.textContent = target + (counter.id === 'counter-years' ? '' : '+');
                    }
                };
                updateCount();
            });
        };

        const counterObserver = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && !animated) {
                animated = true;
                countUp();
            }
        }, { threshold: 0.5 });

        if (countersSection) {
            counterObserver.observe(countersSection);
        }
    });
</script>

<!-- 2. ABOUT SECTION -->
<section id="about" class="py-16 sm:py-20 md:py-28 relative" style="background-color: #eae6dc;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Section heading — portfolio style -->
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-3" <?php echo $aos_fade; ?>>
            <h2 class="text-xs font-bold uppercase tracking-[0.25em] font-poppins" style="color: #b8962e;">Academic Foundation</h2>
            <h3 class="text-3xl sm:text-5xl font-extrabold font-poppins">
                <span style="color: #1a1a1a;">Department </span><span style="color: #5a9a4a;">Vision & Story</span>
            </h3>
            <div class="h-0.5 w-16 mx-auto rounded-full" style="background: linear-gradient(to right, #c8a020, #5a9a4a);"></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            
            <!-- Left Side — Tab Card -->
            <div class="lg:col-span-7 space-y-6" <?php echo $aos_right; ?>>

                <!-- Tab pills — portfolio style -->
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="about-tab-btn active px-4 py-1.5 rounded-full text-xs font-semibold text-white transition-all focus:outline-none" style="background-color: #c8a020;" onclick="switchAboutTab('history')">Our History</button>
                    <button type="button" class="about-tab-btn px-4 py-1.5 rounded-full text-xs font-semibold transition-all focus:outline-none border" style="color: #4a4a4a; border-color: #c8c4b8; background: transparent;" onclick="switchAboutTab('vision')">Vision</button>
                    <button type="button" class="about-tab-btn px-4 py-1.5 rounded-full text-xs font-semibold transition-all focus:outline-none border" style="color: #4a4a4a; border-color: #c8c4b8; background: transparent;" onclick="switchAboutTab('mission')">Mission</button>
                </div>

                <!-- Content card — white with soft shadow -->
                <div class="bg-white rounded-3xl shadow-sm p-8 border" style="border-color: #e8e4da;">
                    <div id="about-tab-content" class="leading-relaxed text-sm space-y-4" style="color: #2a2a2a;">
                        <div id="tab-history"><?php echo $about_history; ?></div>
                        <div id="tab-vision" class="hidden"><?php echo $about_vision; ?></div>
                        <div id="tab-mission" class="hidden"><?php echo $about_mission; ?></div>
                    </div>
                </div>
            </div>

            <!-- Right Side — HOD Card -->
            <div class="lg:col-span-5" <?php echo $aos_left; ?>>
                <div class="bg-white rounded-3xl shadow-sm p-8 border relative overflow-hidden" style="border-color: #e8e4da;">
                    <!-- Decorative corner accent -->
                    <div class="absolute top-0 right-0 w-24 h-24 rounded-bl-full opacity-20" style="background: linear-gradient(135deg, #c8a020, #5a9a4a);"></div>

                    <div class="space-y-5">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-xl shadow-sm" style="background-color: #f5f0e8; color: #c8a020; border: 1px solid #e8d8a0;">
                                <i class="bi bi-chat-quote-fill"></i>
                            </div>
                            <div>
                                <h4 class="font-extrabold text-base" style="color: #1a1a1a;">HOD's Message</h4>
                                <span class="text-[10px] font-bold uppercase tracking-wider" style="color: #8a8070;"><?php echo htmlspecialchars($hod_name); ?></span>
                            </div>
                        </div>
                        
                        <div class="h-px w-full" style="background-color: #ece8e0;"></div>

                        <blockquote class="text-sm italic leading-relaxed" style="color: #3a3a3a; border-left: 3px solid #c8a020; padding-left: 1rem;">
                            <?php echo $about_hod; ?>
                        </blockquote>
                    </div>
                </div>

                <!-- Stats strip below HOD card -->
                <div class="grid grid-cols-2 gap-4 mt-4">
                    <div class="bg-white rounded-2xl p-5 text-center shadow-sm border" style="border-color: #e8e4da;">
                        <div class="text-2xl font-extrabold font-poppins" style="color: #c8a020;">1963</div>
                        <div class="text-[10px] uppercase tracking-widest font-bold mt-1" style="color: #8a8070;">Year Founded</div>
                    </div>
                    <div class="bg-white rounded-2xl p-5 text-center shadow-sm border" style="border-color: #e8e4da;">
                        <div class="text-2xl font-extrabold font-poppins" style="color: #5a9a4a;">52K+</div>
                        <div class="text-[10px] uppercase tracking-widest font-bold mt-1" style="color: #8a8070;">Students at BDU</div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<script>
    function switchAboutTab(tabName) {
        const btns = document.querySelectorAll('.about-tab-btn');
        btns.forEach(btn => {
            if (btn.getAttribute('onclick').includes(tabName)) {
                btn.style.backgroundColor = '#c8a020';
                btn.style.color = '#ffffff';
                btn.style.borderColor = 'transparent';
                btn.classList.add('active');
            } else {
                btn.style.backgroundColor = 'transparent';
                btn.style.color = '#4a4a4a';
                btn.style.borderColor = '#c8c4b8';
                btn.classList.remove('active');
            }
        });

        const contentDivs = document.getElementById('about-tab-content').children;
        for (let div of contentDivs) {
            if (div.id === 'tab-' + tabName) {
                div.classList.remove('hidden');
            } else {
                div.classList.add('hidden');
            }
        }
    }
</script>

<!-- 3. PROGRAMS SECTION -->
<section id="programs" class="py-16 sm:py-20 md:py-28 bg-slate-100 dark:bg-slate-950 text-slate-600 dark:text-slate-300 relative">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="text-center max-w-3xl mx-auto mb-20 space-y-4" <?php echo $aos_fade; ?>>
            <h2 class="text-xs font-bold text-primary uppercase tracking-widest font-poppins">Degree Curriculum</h2>
            <h3 class="text-3xl sm:text-5xl font-extrabold text-slate-900 dark:text-white font-poppins">Our Academic Programs</h3>
            <div class="h-1 w-20 bg-primary mx-auto rounded-full"></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-8">
            <?php if (empty($programs)): ?>
                <div class="col-span-3 text-center py-12 text-slate-400 font-light">
                    No programs registered yet.
                </div>
            <?php else: ?>
                <?php foreach ($programs as $index => $prog): ?>
                    <!-- Program card with staggered delay -->
                    <div class="glass-card rounded-3xl overflow-hidden hover:-translate-y-2 hover:shadow-2xl hover:border-indigo-500/40 hover:shadow-indigo-500/5 transition-all duration-300 flex flex-col justify-between group" <?php echo $aos_fade; ?> data-aos-delay="<?php echo $index * 100; ?>">
                        <div class="p-8 space-y-5">
                            <span class="px-2.5 py-1 rounded-md bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 border border-indigo-500/20 text-[9px] font-bold uppercase tracking-widest inline-block">
                                <?php echo htmlspecialchars($prog['degree_level'] ?? 'Degree'); ?>
                            </span>
                            
                            <h4 class="text-lg font-bold text-slate-900 dark:text-white group-hover:text-primary transition-colors duration-300 font-poppins leading-snug">
                                <?php echo htmlspecialchars($prog['name']); ?>
                            </h4>
                            
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-light leading-relaxed line-clamp-3">
                                <?php echo htmlspecialchars($prog['description']); ?>
                            </p>

                            <div class="flex items-center gap-4 text-[10px] text-slate-500 dark:text-slate-400 border-t border-slate-200 dark:border-slate-800/60 pt-4">
                                <span><i class="bi bi-clock-history mr-1.5 text-primary"></i><?php echo htmlspecialchars($prog['duration'] ?? '4 Years'); ?></span>
                                <span><i class="bi bi-person-workspace mr-1.5 text-primary"></i>Capacity: <?php echo htmlspecialchars($prog['capacity'] ?? '60'); ?> Seats</span>
                            </div>
                        </div>

                        <div class="p-6 bg-slate-900/40 border-t border-slate-900">
                            <button type="button" class="w-full py-2.5 rounded-xl bg-pink-500 hover:bg-blue-600 text-white text-xs font-semibold tracking-wider transition-all duration-200" data-bs-toggle="modal" data-bs-target="#programModal-<?php echo $prog['id']; ?>">
                                Learn Details
                            </button>
                        </div>
                    </div>

                    <!-- Details Modal component -->
                    <div class="modal fade" id="programModal-<?php echo $prog['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <div class="modal-content bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl text-slate-600 dark:text-slate-300 overflow-hidden shadow-2xl">
                                <div class="modal-header border-b border-slate-200 dark:border-slate-800 p-6 flex justify-between items-center">
                                    <h5 class="modal-title text-slate-900 dark:text-white font-extrabold font-poppins"><?php echo htmlspecialchars($prog['name']); ?></h5>
                                    <button type="button" class="btn-close dark:btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body p-8 space-y-6">
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                                        <div class="bg-slate-50 dark:bg-slate-950 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
                                            <span class="text-[9px] uppercase tracking-wider text-slate-400 font-semibold block mb-1">Degree Level</span>
                                            <strong class="text-slate-800 dark:text-white text-xs font-bold"><?php echo htmlspecialchars($prog['degree_level']); ?></strong>
                                        </div>
                                        <div class="bg-slate-50 dark:bg-slate-950 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
                                            <span class="text-[9px] uppercase tracking-wider text-slate-400 font-semibold block mb-1">Syllabus Duration</span>
                                            <strong class="text-slate-800 dark:text-white text-xs font-bold"><?php echo htmlspecialchars($prog['duration']); ?></strong>
                                        </div>
                                        <div class="bg-slate-50 dark:bg-slate-950 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
                                            <span class="text-[9px] uppercase tracking-wider text-slate-400 font-semibold block mb-1">Seats Available</span>
                                            <strong class="text-slate-800 dark:text-white text-xs font-bold"><?php echo htmlspecialchars($prog['capacity']); ?> seats</strong>
                                        </div>
                                        <div class="bg-slate-50 dark:bg-slate-950 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
                                            <span class="text-[9px] uppercase tracking-wider text-slate-400 font-semibold block mb-1">Application Status</span>
                                            <strong class="text-emerald-500 dark:text-emerald-400 text-xs font-bold">Open</strong>
                                        </div>
                                    </div>

                                    <div class="space-y-2">
                                        <h6 class="text-xs font-bold text-slate-800 dark:text-white uppercase tracking-wider">Program Overview</h6>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed font-light"><?php echo htmlspecialchars($prog['description']); ?></p>
                                    </div>

                                    <div class="space-y-2">
                                        <h6 class="text-xs font-bold text-slate-800 dark:text-white uppercase tracking-wider">Eligibility Requirements</h6>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed font-light bg-slate-50 dark:bg-slate-950 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
                                            <?php echo htmlspecialchars($prog['eligibility'] ?? 'Standard departmental engineering criteria. Physics, Chemistry, and Mathematics background with 60%+ average.'); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="modal-footer border-t border-slate-200 dark:border-slate-800 p-6 bg-slate-50 dark:bg-slate-950">
                                    <button type="button" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-blue-600 hover:text-white text-xs font-semibold transition-all" data-bs-dismiss="modal">Close Window</button>
                                    <button type="button" class="px-5 py-2.5 rounded-xl bg-primary text-white text-xs font-semibold transition-all hover:bg-blue-600"
                                        onclick="
                                            var bsModal = bootstrap.Modal.getInstance(this.closest('.modal'));
                                            if (bsModal) {
                                                this.closest('.modal').addEventListener('hidden.bs.modal', function onHidden() {
                                                    this.removeEventListener('hidden.bs.modal', onHidden);
                                                    document.querySelectorAll('.modal-backdrop').forEach(function(el){ el.remove(); });
                                                    document.body.classList.remove('modal-open');
                                                    document.body.style.removeProperty('overflow');
                                                    document.body.style.removeProperty('padding-right');
                                                    openAuthModal('register');
                                                });
                                                bsModal.hide();
                                            } else {
                                                openAuthModal('register');
                                            }
                                        ">Apply Now</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- 4. FACULTY DIRECTORY SECTION -->
<section id="faculty" class="py-16 sm:py-20 md:py-28 relative" style="background-color: #eae6dc;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Section heading — portfolio style -->
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-3" <?php echo $aos_fade; ?>>
            <h2 class="text-xs font-bold uppercase tracking-[0.25em] font-poppins" style="color: #b8962e;">Instructors</h2>
            <h3 class="text-3xl sm:text-5xl font-extrabold font-poppins">
                <span style="color: #1a1a1a;">Our </span><span style="color: #5a9a4a;">Faculty Directory</span>
            </h3>
            <div class="h-0.5 w-16 mx-auto rounded-full" style="background: linear-gradient(to right, #c8a020, #5a9a4a);"></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            <?php if (empty($faculty)): ?>
                <div class="col-span-4 text-center py-12 font-light" style="color: #6a6a5a;">
                    No faculty directories available.
                </div>
            <?php else: ?>
                <?php foreach ($faculty as $fac): ?>
                    <!-- Faculty Card — white card with photo + hover overlay -->
                    <div class="relative overflow-hidden rounded-3xl h-80 sm:h-96 group transition-all duration-300 hover:-translate-y-1 cursor-pointer"
                         <?php echo $aos_fade; ?>
                         onclick="this.classList.toggle('touch-active')"
                         style="background-color: #ffffff;
                                border: 1px solid #e0dbd0;
                                box-shadow: 0 4px 6px -1px rgba(200,160,32,0.12),
                                            0 10px 24px -4px rgba(90,154,74,0.08),
                                            0 1px 0 0 #e8d090 inset;">
                        <!-- Photo -->
                        <div class="w-full h-full">
                            <?php
                                // photo stored relative to project root e.g. "uploads/faculty/abc.jpg"
                                // or a full URL; if empty, show a placeholder gradient
                                $photo_src = '';
                                if (!empty($fac['photo'])) {
                                    if (strpos($fac['photo'], 'http') === 0) {
                                        $photo_src = $fac['photo'];
                                    } else {
                                        $photo_src = getBaseUrlPath() . '/' . ltrim(str_replace('../', '', $fac['photo']), '/');
                                    }
                                }
                            ?>
                            <?php if ($photo_src): ?>
                            <img src="<?php echo htmlspecialchars($photo_src); ?>" alt="<?php echo htmlspecialchars($fac['name']); ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                            <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center" style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%);">
                                <i class="bi bi-person-fill" style="font-size: 5rem; color: #475569;"></i>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Gold top accent bar -->
                        <div class="absolute top-0 left-0 w-full h-1" style="background: linear-gradient(to right, #c8a020, #5a9a4a);"></div>
                        
                        <!-- Details overlay sliding up -->
                        <div class="absolute inset-0 translate-y-[70%] group-hover:translate-y-0 transition-transform duration-500 flex flex-col justify-end p-6 space-y-3"
                             style="background: linear-gradient(to top, rgba(26,26,26,0.92) 0%, rgba(26,26,26,0.7) 60%, transparent 100%);">
                            <div class="space-y-1">
                                <h4 class="font-extrabold text-white text-base leading-none"><?php echo htmlspecialchars($fac['name']); ?></h4>
                                <span class="text-[10px] font-bold tracking-wider mt-1.5 inline-block" style="color: #f0c040;"><?php echo htmlspecialchars($fac['designation']); ?></span>
                            </div>
                            
                            <div class="space-y-2 opacity-0 group-hover:opacity-100 transition-opacity duration-300 delay-100 text-xs font-light">
                                <p class="text-slate-300 text-[10px] leading-snug line-clamp-3 italic mb-2">
                                    <?php echo htmlspecialchars($fac['bio'] ?: 'Departmental research guide and professor.'); ?>
                                </p>
                                <div class="text-[10px] text-slate-300">
                                    <strong class="text-slate-400 block mb-0.5">Specialization:</strong>
                                    <?php echo htmlspecialchars($fac['specialization'] ?: 'Computer Science'); ?>
                                </div>
                                <div class="flex items-center gap-1.5 text-[10px] pt-2" style="border-top: 1px solid rgba(255,255,255,0.15);">
                                    <i class="bi bi-envelope" style="color: #c8a020;"></i>
                                    <a href="mailto:<?php echo htmlspecialchars($fac['email']); ?>" class="hover:text-white transition-colors truncate text-slate-300"><?php echo htmlspecialchars($fac['email']); ?></a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- 5. MEDIA GALLERY SECTION -->
<section id="gallery" class="py-16 sm:py-20 md:py-28 bg-slate-950 text-slate-300 relative">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="text-center max-w-3xl mx-auto mb-20 space-y-4" <?php echo $aos_fade; ?>>
            <h2 class="text-xs font-bold text-primary uppercase tracking-widest font-poppins">Exhibits</h2>
            <h3 class="text-3xl sm:text-5xl font-extrabold text-white font-poppins">Academic Media Gallery</h3>
            <div class="h-1 w-20 bg-primary mx-auto rounded-full"></div>
        </div>

        <!-- Filter tabs menu -->
        <div class="flex justify-center gap-6 mb-12" <?php echo $aos_fade; ?>>
            <button type="button" class="gallery-filter-btn active text-xs font-bold uppercase tracking-widest pb-1 border-b-2 border-primary text-primary focus:outline-none" onclick="filterGallery('all', this)">All</button>
            <button type="button" class="gallery-filter-btn text-xs font-bold uppercase tracking-widest pb-1 border-b-2 border-transparent text-slate-400 hover:text-white transition-all focus:outline-none" onclick="filterGallery('image', this)">Photos</button>
            <button type="button" class="gallery-filter-btn text-xs font-bold uppercase tracking-widest pb-1 border-b-2 border-transparent text-slate-400 hover:text-white transition-all focus:outline-none" onclick="filterGallery('video', this)">Videos</button>
        </div>

        <!-- Bento Grid display -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6" id="gallery-grid-items">
            <?php if (empty($gallery)): ?>
                <div class="col-span-3 text-center py-12 text-slate-500 font-light">
                    No approved media files found in library.
                </div>
            <?php else: ?>
                <?php foreach ($gallery as $item):
                    $raw = $item['file_path'];

                    if (strpos($raw, 'http') === 0) {
                        // Already a full URL
                        $display_path = $raw;
                    } else {
                        // All other paths are relative to project root — prepend base URL
                        $display_path = getBaseUrlPath() . '/' . ltrim(str_replace('../', '', $raw), '/');
                    }
                ?>
                    <div class="gallery-item-card bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden relative aspect-video group cursor-pointer shadow-lg" data-type="<?php echo $item['file_type']; ?>" <?php echo $aos_fade; ?> onclick="openLightbox('<?php echo htmlspecialchars($display_path); ?>', '<?php echo $item['file_type']; ?>')">
                        <img src="<?php echo htmlspecialchars($item['file_type'] === 'image' ? $display_path : ''); ?>" 
                             alt="<?php echo htmlspecialchars($item['title'] ?: 'Gallery item'); ?>"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                             onerror="this.style.display='none'">
                        
                        <?php if ($item['file_type'] === 'video'): ?>
                            <div class="absolute inset-0 flex items-center justify-center text-white bg-slate-950/20 group-hover:bg-slate-950/40 transition-colors duration-300">
                                <div class="w-12 h-12 rounded-full bg-primary/95 flex items-center justify-center shadow-lg shadow-primary/20 transform group-hover:scale-110 transition-transform duration-300">
                                    <i class="bi bi-play-fill text-xl ml-1"></i>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent translate-y-full group-hover:translate-y-0 transition-transform duration-500 flex flex-col justify-end p-6">
                            <h4 class="font-bold text-white text-sm font-poppins"><?php echo htmlspecialchars($item['title'] ?: 'Academic Highlight'); ?></h4>
                            <p class="text-[10px] text-slate-300 font-light line-clamp-2 mt-1"><?php echo htmlspecialchars($item['description'] ?: 'Department event capture.'); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</section>

<script>
    function filterGallery(type, btn) {
        const buttons = document.querySelectorAll('.gallery-filter-btn');
        buttons.forEach(b => {
            b.classList.remove('text-primary', 'border-primary', 'active');
            b.classList.add('text-slate-400', 'border-transparent');
        });
        btn.classList.add('text-primary', 'border-primary', 'active');
        btn.classList.remove('text-slate-400', 'border-transparent');

        const cards = document.querySelectorAll('.gallery-item-card');
        cards.forEach(card => {
            const cardType = card.getAttribute('data-type');
            if (type === 'all' || cardType === type) {
                card.classList.remove('hidden');
                // Retrigger animations if visible
                card.style.opacity = '1';
                card.style.transform = 'scale(1)';
            } else {
                card.classList.add('hidden');
                card.style.opacity = '0';
                card.style.transform = 'scale(0.95)';
            }
        });
    }
</script>

<!-- 6. EVENTS & TIMELINE SECTION -->
<section id="events" class="py-16 sm:py-24 md:py-28 relative" style="background-color: #eae6dc;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Section heading -->
        <div class="text-center max-w-3xl mx-auto mb-12 sm:mb-16 space-y-3" <?php echo $aos_fade; ?>>
            <h2 class="text-xs font-bold uppercase tracking-[0.25em] font-poppins" style="color: #b8962e;">Calendar</h2>
            <h3 class="text-2xl sm:text-3xl md:text-5xl font-extrabold font-poppins">
                <span style="color: #1a1a1a;">Events & </span><span style="color: #5a9a4a;">Announcements</span>
            </h3>
            <div class="h-0.5 w-16 mx-auto rounded-full" style="background: linear-gradient(to right, #c8a020, #5a9a4a);"></div>
        </div>

        <!-- Timeline vertical items -->
        <div class="relative max-w-3xl mx-auto pl-8 space-y-6 sm:space-y-8" style="border-left: 2px solid #ddd8cc;">
            <?php if (empty($timeline)): ?>
                <p class="text-center font-light py-8" style="color: #6a6a5a;">No public notices or events scheduled.</p>
            <?php else: ?>
                <?php foreach ($timeline as $index => $item): ?>
                    <div class="relative group" <?php echo $aos_fade; ?>>
                        <!-- Node dot — fixed position that works on all screen sizes -->
                        <div class="absolute -left-[21px] top-4 w-4 h-4 rounded-full border-4 transition-all duration-300 z-10"
                             style="background: #ffffff; border-color: #c8a020;"></div>

                        <!-- White card -->
                        <div class="bg-white rounded-3xl p-6 hover:-translate-y-1 transition-all duration-300"
                             style="border-left: 4px solid <?php echo $item['type'] === 'event' ? '#5a9a4a' : '#c8a020'; ?>;
                                    border-top: 1px solid <?php echo $item['type'] === 'event' ? '#b8ddb8' : '#e8d090'; ?>;
                                    border-right: 1px solid <?php echo $item['type'] === 'event' ? '#b8ddb8' : '#e8d090'; ?>;
                                    border-bottom: 1px solid <?php echo $item['type'] === 'event' ? '#b8ddb8' : '#e8d090'; ?>;
                                    box-shadow: 0 4px 6px -1px <?php echo $item['type'] === 'event' ? 'rgba(90,154,74,0.15)' : 'rgba(200,160,32,0.15)'; ?>,
                                                0 10px 24px -4px <?php echo $item['type'] === 'event' ? 'rgba(90,154,74,0.10)' : 'rgba(200,160,32,0.10)'; ?>,
                                                0 1px 0 0 <?php echo $item['type'] === 'event' ? '#b8ddb8' : '#e8d090'; ?> inset;">

                            <div class="flex justify-between items-start gap-4 flex-wrap sm:flex-nowrap">
                                <!-- Badge pill -->
                                <span class="px-3 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider"
                                      style="background-color: <?php echo $item['type'] === 'event' ? '#edf7ed' : '#fef9ec'; ?>;
                                             color: <?php echo $item['type'] === 'event' ? '#5a9a4a' : '#c8a020'; ?>;
                                             border: 1px solid <?php echo $item['type'] === 'event' ? '#b8ddb8' : '#e8d090'; ?>;">
                                    <?php echo htmlspecialchars($item['type']); ?>
                                </span>
                                <span class="text-[10px] font-mono font-light" style="color: #8a8070;">
                                    <?php echo date('M d, Y', strtotime($item['date'])); ?>
                                </span>
                            </div>

                            <h4 class="text-base font-bold mt-3 font-poppins leading-snug transition-colors group-hover:opacity-80"
                                style="color: #1a1a1a;">
                                <?php echo htmlspecialchars($item['title']); ?>
                            </h4>

                            <p class="text-xs leading-relaxed mt-2" style="color: #4a4a3a;">
                                <?php echo htmlspecialchars($item['content']); ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- Wave divider SVG before contact -->
<div class="w-full overflow-hidden leading-none z-10" style="background-color: #eae6dc;">
    <svg viewBox="0 0 1200 120" preserveAspectRatio="none" class="relative block w-full h-[50px]" style="fill: #f0f0ec;">
        <path d="M985.66,92.83C906.67,72,823.78,31,743.84,14.19c-82.26-17.34-168.06-16.33-250.45.39-57.84,11.73-114,31.07-172,41.86A600.21,600.21,0,0,1,0,27.35V120H1200V95.8C1132.19,118.92,1055.71,111.31,985.66,92.83Z"></path>
    </svg>
</div>

<!-- 7. CONTACT & INQUIRIES SECTION -->
<section id="contact" class="py-16 sm:py-20 md:py-28 bg-slate-100 dark:bg-slate-950 text-slate-600 dark:text-slate-300 relative">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="text-center max-w-3xl mx-auto mb-20 space-y-4" <?php echo $aos_fade; ?>>
            <h2 class="text-xs font-bold text-primary uppercase tracking-widest font-poppins">Get In Touch</h2>
            <h3 class="text-3xl sm:text-5xl font-extrabold text-slate-900 dark:text-white font-poppins">Contact Department Admissions</h3>
            <div class="h-1 w-20 bg-primary mx-auto rounded-full"></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            
            <!-- Left Side contact Form (7 cols) -->
            <div class="lg:col-span-7" <?php echo $aos_right; ?>>
                <div class="glass-card p-8 sm:p-10 rounded-3xl relative overflow-hidden shadow-2xl">
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-6 font-poppins">Admissions Inquiry Form</h4>
                    
                    <form id="contact-inquiry-form" class="space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div class="floating-group">
                                <input type="text" name="name" id="contact-name" class="floating-input w-full px-4 py-3.5 border rounded-xl text-xs placeholder-transparent focus:outline-none focus:ring-2 transition-all" style="background-color: #1e293b; border-color: #334155; color: #f1f5f9; focus-ring-color: var(--tw-ring-color);" placeholder="Name" required>
                                <label for="contact-name" class="floating-label text-xs">Your Name</label>
                            </div>
                            <div class="floating-group">
                                <input type="email" name="email" id="contact-email" class="floating-input w-full px-4 py-3.5 border rounded-xl text-xs placeholder-transparent focus:outline-none focus:ring-2 transition-all" style="background-color: #1e293b; border-color: #334155; color: #f1f5f9;" placeholder="Email" required>
                                <label for="contact-email" class="floating-label text-xs">Your Email</label>
                            </div>
                        </div>
                        <div class="floating-group">
                            <input type="text" name="subject" id="contact-subject" class="floating-input w-full px-4 py-3.5 border rounded-xl text-xs placeholder-transparent focus:outline-none focus:ring-2 transition-all" style="background-color: #1e293b; border-color: #334155; color: #f1f5f9;" placeholder="Subject" required>
                            <label for="contact-subject" class="floating-label text-xs">Inquiry Subject</label>
                        </div>
                        <div class="floating-group">
                            <textarea name="message" id="contact-message" rows="5" class="floating-input w-full px-4 py-3.5 border rounded-xl text-xs placeholder-transparent focus:outline-none focus:ring-2 transition-all" style="background-color: #1e293b; border-color: #334155; color: #f1f5f9;" placeholder="Message" required></textarea>
                            <label for="contact-message" class="floating-label text-xs">How can we help you?</label>
                        </div>

                        <!-- Success Alert Message container -->
                        <div id="contact-success-toast" class="hidden p-4 rounded-xl text-xs bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/40 items-start gap-2.5 animate-pulse">
                            <i class="bi bi-check-circle-fill text-sm"></i>
                            <span class="font-light leading-relaxed">Your message has been delivered successfully! Our department administrative desk will review your inquiry shortly.</span>
                        </div>

                        <div id="contact-error-toast" class="hidden p-4 rounded-xl text-xs bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/40 items-start gap-2.5">
                            <i class="bi bi-exclamation-octagon-fill text-sm"></i>
                            <span class="font-light leading-relaxed" id="contact-error-text">Failed to deliver message. Please check all fields and try again.</span>
                        </div>

                        <button type="submit" class="w-full py-3.5 rounded-xl text-xs font-bold text-white uppercase tracking-wider transform hover:-translate-y-0.5 transition-all shadow-lg overflow-hidden relative send-wave-btn">
                            <!-- Wave layers -->
                            <span class="absolute inset-0 pointer-events-none" style="background: linear-gradient(135deg, #22c55e 0%, #22c55e 33%, #eab308 33%, #eab308 66%, #ef4444 66%, #ef4444 100%); clip-path: ellipse(120% 100% at 50% 0%);"></span>
                            <span class="absolute inset-0 pointer-events-none" style="background: linear-gradient(135deg, #16a34a 0%, #16a34a 33%, #ca8a04 33%, #ca8a04 66%, #dc2626 66%, #dc2626 100%); clip-path: ellipse(110% 85% at 50% 100%); opacity: 0.5;"></span>
                            <span class="relative z-10">Send Message</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Side details info (5 cols) -->
            <div class="lg:col-span-5 space-y-8" <?php echo $aos_left; ?>>
                <div class="space-y-6">
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 rounded-xl bg-red-500/10 flex items-center justify-center text-red-500 text-lg border border-red-500/30 shrink-0">
                            <i class="bi bi-geo-alt-fill"></i>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Office Location</span>
                            <span class="text-xs text-slate-600 dark:text-slate-300 font-light mt-0.5"><?php echo htmlspecialchars($footer_address); ?></span>
                        </div>
                    </div>

                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 rounded-xl bg-green-500/10 flex items-center justify-center text-green-500 text-lg border border-green-500/30 shrink-0">
                            <i class="bi bi-telephone-fill"></i>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Direct Phone</span>
                            <span class="text-xs text-slate-600 dark:text-slate-300 font-light mt-0.5"><?php echo htmlspecialchars($footer_phone); ?></span>
                        </div>
                    </div>

                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 rounded-xl bg-sky-400/10 flex items-center justify-center text-sky-400 text-lg border border-sky-400/30 shrink-0">
                            <i class="bi bi-envelope-fill"></i>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Administrative Email</span>
                            <a href="mailto:<?php echo htmlspecialchars($footer_email); ?>" class="text-xs text-slate-600 dark:text-slate-300 font-light hover:text-sky-400 transition-all mt-0.5 block"><?php echo htmlspecialchars($footer_email); ?></a>
                        </div>
                    </div>
                </div>

                <!-- Iframe Map — Haik, Dessie, Ethiopia (Satellite) -->
                <div class="rounded-3xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-lg aspect-video w-full bg-slate-100 dark:bg-slate-900">
                    <iframe src="<?php echo htmlspecialchars($contact_map); ?>" class="w-full h-full border-0" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>

        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const contactForm = document.getElementById('contact-inquiry-form');
        const successToast = document.getElementById('contact-success-toast');
        const errorToast = document.getElementById('contact-error-toast');
        const errorText = document.getElementById('contact-error-text');

        if (contactForm) {
            contactForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                successToast.classList.add('hidden');
                errorToast.classList.add('hidden');

                const formData = new FormData(contactForm);
                
                // Submit form inputs to submit-contact.php via Fetch API
                fetch('../api/submit-contact.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        successToast.classList.remove('hidden');
                        contactForm.reset();
                    } else {
                        errorText.textContent = data.message || "Failed to deliver message.";
                        errorToast.classList.remove('hidden');
                    }
                })
                .catch(error => {
                    errorText.textContent = "Network error. Please try again later.";
                    errorToast.classList.remove('hidden');
                });
            });
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
