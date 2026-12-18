(() => {
    const root = document.querySelector('[data-news-hero]');
    if (!root) return;
    const slides = [...root.querySelectorAll('[data-news-slide]')];
    if (slides.length < 2) return;
    const controls = root.querySelector('[data-news-controls]');
    const play = root.querySelector('[data-news-play]');
    const status = root.querySelector('[data-news-status]');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const duration = 5000;
    let current = 0, elapsed = 0, last = null, playing = true;
    let transitionTimer = null;
    const canPlay = () => playing && !document.hidden;
    const paint = () => {
        root.classList.toggle('is-paused', !canPlay());
        play.dataset.state = playing ? 'playing' : 'paused';
        play.setAttribute('aria-label', playing ? 'Pause slideshow' : 'Play slideshow');
    };
    function show(index, announce = false, direction = 1) {
        const previous = current;
        current = (index + slides.length) % slides.length;
        const changed = previous !== current;
        clearTimeout(transitionTimer);
        slides.forEach(slide => slide.classList.remove('is-outgoing', 'is-entering'));
        root.classList.toggle('is-reverse', direction < 0);
        if (changed && !reduced.matches) {
            slides[previous].classList.add('is-outgoing');
            slides[current].classList.add('is-entering');
            transitionTimer = setTimeout(() => {
                slides.forEach(slide => slide.classList.remove('is-outgoing', 'is-entering'));
            }, 1100);
        }
        slides.forEach((slide, i) => {
            const active = i === current;
            slide.classList.toggle('is-active', active);
            slide.inert = !active;
            if (active) slide.removeAttribute('aria-hidden');
            else slide.setAttribute('aria-hidden', 'true');
        });
        if (announce) status.textContent = `Story ${current + 1} of ${slides.length}: ${slides[current].querySelector('h2').textContent}`;
        elapsed = 0;
        paint();
    }
    // Manual browsing resets the timer without changing the Play/Pause setting.
    function manual(index) { show(index, true, index < current ? -1 : 1); }
    root.querySelector('[data-news-prev]').addEventListener('click', () => manual(current - 1));
    root.querySelector('[data-news-next]').addEventListener('click', () => manual(current + 1));
    play.addEventListener('click', () => { playing = !playing; elapsed = 0; paint(); });
    root.addEventListener('keydown', e => {
        if (!controls.contains(e.target)) return;
        if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { e.preventDefault(); manual(current + (e.key === 'ArrowRight' ? 1 : -1)); }
    });
    document.addEventListener('visibilitychange', () => { last = null; paint(); });
    function tick(now) {
        if (last !== null && canPlay()) {
            elapsed += Math.min(now - last, 100);
            if (elapsed >= duration) show(current + 1);
        }
        last = now;
        requestAnimationFrame(tick);
    }
    controls.hidden = false;
    show(0);
    requestAnimationFrame(tick);
})();
