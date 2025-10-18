import 'bootstrap';       // bs + popper
import 'admin-lte';       // AdminLTE v4 JS
import 'overlayscrollbars';
import { Dropdown } from 'bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    // Attach semua toggler dropdown
    document.querySelectorAll('[data-bs-toggle="dropdown"]').forEach((el) => {
        Dropdown.getOrCreateInstance(el);
        // debug event (cek di console saat klik)
        el.addEventListener('shown.bs.dropdown', () => console.log('Dropdown shown'));
        el.addEventListener('hidden.bs.dropdown', () => console.log('Dropdown hidden'));
    });
});