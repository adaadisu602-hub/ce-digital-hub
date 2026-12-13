        </main>
    </div>

    <!-- ═══════════════════════════════════════════════════
         GLOBAL DASHBOARD SCRIPTS
         ═══════════════════════════════════════════════════ -->
    <script>
    (function() {
        // ── 1. GSAP Entrance Animations (deferred to DOMContentLoaded) ─
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof gsap !== 'undefined') {
                gsap.fromTo('.stat-card',
                    { y: 28, opacity: 0 },
                    { y: 0, opacity: 1, duration: 0.55, stagger: 0.10, ease: 'power2.out', delay: 0.1, clearProps: 'all' }
                );
                gsap.fromTo('.chart-card',
                    { y: 20, opacity: 0 },
                    { y: 0, opacity: 1, duration: 0.55, stagger: 0.12, ease: 'power2.out', delay: 0.3, clearProps: 'all' }
                );
                gsap.fromTo('.page-title',
                    { x: -20, opacity: 0 },
                    { x: 0, opacity: 1, duration: 0.5, ease: 'power2.out', delay: 0.05, clearProps: 'all' }
                );
            }
        });

        // ── 2. Count-Up Animation on Stat Numbers ───────────────────
        function animateCountUp(el) {
            const target = parseFloat(el.getAttribute('data-count') || el.textContent.replace(/[^0-9.]/g, ''));
            const suffix = el.getAttribute('data-suffix') || '';
            const prefix = el.getAttribute('data-prefix') || '';
            const isFloat = el.getAttribute('data-float') === '1';
            if (isNaN(target)) return;

            const duration = 1200;
            const startTime = performance.now();

            function update(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3); // ease-out cubic
                const current = target * eased;
                el.textContent = prefix + (isFloat ? current.toFixed(1) : Math.round(current).toLocaleString()) + suffix;
                if (progress < 1) requestAnimationFrame(update);
            }
            requestAnimationFrame(update);
        }

        // Observe stat numbers and trigger count-up when visible
        const statNums = document.querySelectorAll('.stat-number');
        if (statNums.length > 0) {
            const obs = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateCountUp(entry.target);
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.5 });
            statNums.forEach(n => obs.observe(n));
        }

        // ── 3. Dark Mode Chart Updates ───────────────────────────────
        function getChartColors() {
            const isDark = document.documentElement.classList.contains('dark');
            return {
                gridColor: isDark ? '#374151' : '#F1F5F9',
                tickColor: isDark ? '#9CA3AF' : '#64748B',
                legendColor: isDark ? '#D1D5DB' : '#475569',
                tooltipBg: isDark ? '#1F2937' : '#FFFFFF',
                tooltipTitle: isDark ? '#F9FAFB' : '#1E293B',
                tooltipBody: isDark ? '#D1D5DB' : '#475569',
                chartBorderColor: isDark ? '#4B5563' : '#FFFFFF',
            };
        }

        // Global Chart.js defaults that respond to theme
        function applyChartTheme() {
            if (typeof Chart === 'undefined') return;
            const c = getChartColors();
            Chart.defaults.color = c.tickColor;
            Chart.defaults.plugins.legend.labels.color = c.legendColor;
            Chart.defaults.scale.grid.color = c.gridColor;
            Chart.defaults.scale.ticks.color = c.tickColor;

            // Update all existing charts
            Object.values(Chart.instances).forEach(chart => {
                if (chart.options.scales) {
                    Object.values(chart.options.scales).forEach(scale => {
                        if (scale.grid) scale.grid.color = c.gridColor;
                        if (scale.ticks) scale.ticks.color = c.tickColor;
                    });
                }
                if (chart.options.plugins?.legend?.labels) {
                    chart.options.plugins.legend.labels.color = c.legendColor;
                }
                chart.update('none');
            });
        }

        // Apply on load
        document.addEventListener('DOMContentLoaded', applyChartTheme);

        // Apply on theme change
        window.addEventListener('theme-changed', applyChartTheme);

        // ── 4. CSRF Token injection + Form Loading State ─────────────
        document.addEventListener('DOMContentLoaded', function() {
            // Inject CSRF token into every form that doesn't already have it
            const csrfToken = '<?php echo htmlspecialchars(csrf_token()); ?>';
            document.querySelectorAll('form').forEach(form => {
                if (!form.querySelector('input[name="_csrf"]')) {
                    const inp = document.createElement('input');
                    inp.type  = 'hidden';
                    inp.name  = '_csrf';
                    inp.value = csrfToken;
                    form.appendChild(inp);
                }
            });

            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (form.checkValidity && !form.checkValidity()) return;
                    const submitBtns = form.querySelectorAll('button[type="submit"]');
                    submitBtns.forEach(btn => {
                        setTimeout(() => {
                            btn.disabled = true;
                            const isUpload = form.getAttribute('enctype') === 'multipart/form-data';
                            btn.innerHTML = `<span class="inline-block w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin mr-1.5"></span>${isUpload ? 'Uploading...' : 'Processing...'}`;
                        }, 1);
                    });
                });
            });

            // Delete confirm modals (inline forms)
            document.querySelectorAll('[data-confirm]').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    const msg = this.getAttribute('data-confirm') || 'Are you sure?';
                    if (!confirm(msg)) e.preventDefault();
                });
            });
        });

    })();
    </script>
</body>
</html>
