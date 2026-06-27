{{-- Orchestrated, cheerful motion: scroll-reveal + hero parallax. Honors reduced-motion. --}}
<script>
(function () {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // --- scroll reveals (progressive enhancement) ---
    const reveals = Array.from(document.querySelectorAll('.sh-reveal'));
    if (reduce || !('IntersectionObserver' in window)) {
        // leave everything visible (no .sh-anim) — no hidden state to undo
    } else {
        document.body.classList.add('sh-anim'); // now .sh-reveal starts hidden
        const io = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.14, rootMargin: '0px 0px -8% 0px' });

        reveals.forEach((el, i) => {
            // gentle stagger for siblings entering together
            el.style.transitionDelay = (Math.min(i, 6) * 60) + 'ms';
            io.observe(el);
        });
    }

    // --- hero parallax (mouse + light scroll) ---
    if (reduce) return;
    const layers = Array.from(document.querySelectorAll('[data-parallax]'));
    if (!layers.length) return;

    let tx = 0, ty = 0, cx = 0, cy = 0, raf = null;

    function loop() {
        cx += (tx - cx) * 0.08;
        cy += (ty - cy) * 0.08;
        layers.forEach(el => {
            const d = parseFloat(el.getAttribute('data-depth')) || 0.05;
            el.style.transform = 'translate(' + (cx * d * 40).toFixed(2) + 'px,' + (cy * d * 28).toFixed(2) + 'px)';
        });
        if (Math.abs(tx - cx) > 0.001 || Math.abs(ty - cy) > 0.001) {
            raf = requestAnimationFrame(loop);
        } else { raf = null; }
    }
    function kick() { if (!raf) raf = requestAnimationFrame(loop); }

    const hero = document.querySelector('.sh-hero');
    if (hero) {
        hero.addEventListener('mousemove', (e) => {
            const r = hero.getBoundingClientRect();
            tx = ((e.clientX - r.left) / r.width - 0.5) * 2;
            ty = ((e.clientY - r.top) / r.height - 0.5) * 2;
            kick();
        });
        hero.addEventListener('mouseleave', () => { tx = 0; ty = 0; kick(); });
    }
})();
</script>
