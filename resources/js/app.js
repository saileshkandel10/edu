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

Alpine.start();
