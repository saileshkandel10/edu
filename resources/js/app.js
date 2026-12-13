import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

// UI-only form helper for Login/Register (student accounts arrive in
// Batch 4): validates in the browser and shows an honest notice.
// Enquiry/contact/notify forms post to the server (Batch 3).
Alpine.data('demoForm', () => ({
    sent: false,
    submit(event) {
        const form = event.target;
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
        this.sent = true;
        form.reset();
    },
}));

// Dashboard KPI count-up. Honours prefers-reduced-motion and never
// changes the final (real) value rendered by the server.
Alpine.data('countUp', (target = 0, prefix = '', suffix = '') => ({
    display: prefix + Math.round(target).toLocaleString('en-IN') + suffix,
    init() {
        const final = Math.round(target);
        if (final <= 0 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const duration = 900;
        const start = performance.now();
        const tick = (now) => {
            const t = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            this.display = prefix + Math.round(final * eased).toLocaleString('en-IN') + suffix;
            if (t < 1) requestAnimationFrame(tick);
        };
        this.display = prefix + '0' + suffix;
        requestAnimationFrame(tick);
    },
}));

// PW-style infinite banner slider. Track layout: [clone of last,
// real slides 1..n, clone of first]. Physical index p runs 0..n+1,
// real index i = ((p - 1) mod n). Every resting position is a real
// slide centred with previous/next peeks on both sides; when scrolling
// settles on a clone we instantly (snap disabled, no animation)
// reposition to the identical real slide, so the loop is seamless.
Alpine.data('heroSlider', (n = 1) => ({
    i: 0,
    p: 1,
    n,
    timer: null,
    resumeTimer: null,
    settleTimer: null,
    raf: null,
    jumping: false,
    dragging: false,
    dragMoved: false,
    dragStartX: 0,
    dragStartScroll: 0,
    reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    track() { return this.$refs.track; },
    slides() { return [...this.track().querySelectorAll('[data-slide]')]; },
    realOf(p) { return (((p - 1) % this.n) + this.n) % this.n; },
    targetFor(p) {
        const t = this.track(), s = this.slides()[p];
        if (!s) return 0;
        const max = t.scrollWidth - t.clientWidth;
        const left = s.offsetLeft - (t.clientWidth - s.offsetWidth) / 2;
        return Math.max(0, Math.min(left, max));
    },
    nearest() {
        const t = this.track(), centre = t.scrollLeft + t.clientWidth / 2;
        let best = 1, bestDist = Infinity;
        this.slides().forEach((s, p) => {
            const d = Math.abs((s.offsetLeft + s.offsetWidth / 2) - centre);
            if (d < bestDist) { bestDist = d; best = p; }
        });
        return { p: best, dist: bestDist };
    },
    goPhysical(p, instant = false) {
        this.p = p;
        this.i = this.realOf(p);
        this.track().scrollTo({
            left: this.targetFor(p),
            behavior: (instant || this.reduced) ? 'auto' : 'smooth',
        });
    },
    go(k) { this.goPhysical(k + 1); },
    next() {
        if (this.p > this.n) this.jump(1);
        this.goPhysical(this.p + 1);
    },
    prev() {
        if (this.p < 1) this.jump(this.n);
        this.goPhysical(this.p - 1);
    },
    // Instant, invisible reposition from a clone to its real slide.
    jump(p) {
        const t = this.track();
        this.jumping = true;
        t.classList.add('hero-no-snap');
        t.scrollLeft = this.targetFor(p);
        this.p = p;
        this.i = this.realOf(p);
        requestAnimationFrame(() => requestAnimationFrame(() => {
            t.classList.remove('hero-no-snap');
            this.jumping = false;
        }));
    },
    settle() {
        if (this.dragging || this.jumping) return;
        const { p, dist } = this.nearest();
        if (dist > 3) return; // still travelling; snap + next scroll event will re-check
        if (p === 0) this.jump(this.n);
        else if (p === this.n + 1) this.jump(1);
        else { this.p = p; this.i = this.realOf(p); }
    },
    onScroll() {
        if (this.jumping) return;
        if (!this.raf) {
            this.raf = requestAnimationFrame(() => {
                this.raf = null;
                const { p } = this.nearest();
                this.p = p;
                this.i = this.realOf(p);
            });
        }
        clearTimeout(this.settleTimer);
        this.settleTimer = setTimeout(() => this.settle(), 140);
    },
    start() { this.stop(); if (!this.reduced) this.timer = setInterval(() => this.next(), 5000); },
    stop() { if (this.timer) clearInterval(this.timer); this.timer = null; },
    pauseThenResume() {
        this.stop();
        clearTimeout(this.resumeTimer);
        this.resumeTimer = setTimeout(() => this.start(), 6000);
    },
    onPointerDown(e) {
        if (e.pointerType !== 'mouse' || e.button !== 0) return;
        this.dragging = true; this.dragMoved = false;
        this.dragStartX = e.clientX; this.dragStartScroll = this.track().scrollLeft;
        this.track().setPointerCapture(e.pointerId);
    },
    onPointerMove(e) {
        if (!this.dragging) return;
        const dx = e.clientX - this.dragStartX;
        if (Math.abs(dx) > 4) this.dragMoved = true;
        if (this.dragMoved) this.track().scrollLeft = this.dragStartScroll - dx;
    },
    onPointerUp() {
        if (!this.dragging) return;
        this.dragging = false;
        this.goPhysical(this.nearest().p);
        this.pauseThenResume();
        setTimeout(() => { this.dragMoved = false; }, 0);
    },
    init() {
        this.$nextTick(() => { this.goPhysical(1, true); this.start(); });
        let resizeTimer = null;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => this.goPhysical(this.i + 1, true), 120);
        });
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) this.stop(); else this.start();
        });
    },
}));

Alpine.start();

