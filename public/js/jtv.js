// Small touches shared by every page. Everything works without it.
(() => {
    // Top bar over the home hero: clear at the top, solid once scrolled.
    const topbar = document.querySelector('[data-topbar]');
    if (topbar) {
        const update = () => topbar.style.setProperty('--scrolled', Math.min(1, window.scrollY / 400).toFixed(3));
        update();
        window.addEventListener('scroll', update, { passive: true });
    }

    // Hero: auto-advances like a trailer reel; dots, swipes and keys restart the timer.
    const hero = document.querySelector('[data-hero]');
    if (hero) {
        const slides = [...hero.querySelectorAll('.hero-slide')];
        const panes = [...hero.querySelectorAll('[data-pane]')];
        const dots = [...hero.querySelectorAll('[data-dot]')];
        let page = 0, timer;
        const go = (i) => {
            page = (i + slides.length) % slides.length;
            slides.forEach((s, j) => { s.classList.toggle('on', j === page); s.setAttribute('aria-hidden', j === page ? 'false' : 'true'); });
            panes.forEach((p, j) => p.classList.toggle('on', j === page));
            dots.forEach((d, j) => d.classList.toggle('on', j === page));
            schedule();
        };
        const schedule = () => {
            clearTimeout(timer);
            if (slides.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                timer = setTimeout(() => go(page + 1), 7000);
            }
        };
        dots.forEach((d) => d.addEventListener('click', () => go(Number(d.dataset.dot))));
        let x0 = null;
        hero.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
        hero.addEventListener('touchend', (e) => {
            if (x0 === null) return;
            const dx = e.changedTouches[0].clientX - x0;
            if (Math.abs(dx) > 50) go(page + (dx < 0 ? 1 : -1));
            x0 = null;
        });
        hero.addEventListener('mouseenter', () => clearTimeout(timer));
        hero.addEventListener('mouseleave', schedule);
        document.addEventListener('visibilitychange', () => (document.hidden ? clearTimeout(timer) : schedule()));
        schedule();
    }

    // Rows: arrow buttons on desktop that page through the strip.
    document.querySelectorAll('[data-row]').forEach((row) => {
        const strip = row.querySelector('.strip');
        const prev = row.querySelector('.strip-arrow.prev');
        const next = row.querySelector('.strip-arrow.next');
        const sync = () => {
            prev.hidden = strip.scrollLeft < 8;
            next.hidden = strip.scrollLeft + strip.clientWidth >= strip.scrollWidth - 8;
        };
        const page = (dir) => strip.scrollBy({ left: dir * strip.clientWidth * 0.85, behavior: 'smooth' });
        prev.addEventListener('click', () => page(-1));
        next.addEventListener('click', () => page(1));
        strip.addEventListener('scroll', sync, { passive: true });
        window.addEventListener('resize', sync);
        sync();
    });

    // Password fields: the eye button shows or hides what's typed.
    document.querySelectorAll('[data-eye]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('input');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            btn.classList.toggle('on', show);
        });
    });

    // Buttons show a spinner while their form submits, and can't be pressed twice.
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const btn = e.submitter || form.querySelector('[type=submit]');
            if (form.dataset.confirm && !confirm(form.dataset.confirm)) { e.preventDefault(); return; }
            if (btn && btn.classList.contains('btn')) { btn.classList.add('busy'); }
        });
    });
    document.querySelectorAll('[data-busy-on-click]').forEach((a) => a.addEventListener('click', () => {
        a.classList.add('busy');
        a.lastChild.textContent = 'Loading…';
    }));
    // Coming back with the browser's Back button restores the page as it was; clear spinners.
    window.addEventListener('pageshow', () => document.querySelectorAll('.busy').forEach((b) => b.classList.remove('busy')));

    // Search as you type, like the app.
    const search = document.querySelector('[data-search]');
    if (search) {
        const input = search.querySelector('input[name=q]');
        input.setSelectionRange(input.value.length, input.value.length);
        let t;
        input.addEventListener('input', () => {
            clearTimeout(t);
            t = setTimeout(() => search.requestSubmit(), 450);
        });
    }

    // Lists that refresh themselves (My devices, a pending payment).
    const auto = document.querySelector('[data-refresh]');
    if (auto) setTimeout(() => { if (!document.hidden) location.reload(); }, Number(auto.dataset.refresh) * 1000);
})();
