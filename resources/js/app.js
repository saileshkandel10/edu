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

Alpine.start();
