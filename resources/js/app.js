import './bootstrap';
import './alertify';

import Alpine from 'alpinejs';

// Livewire pages bring their own Alpine; starting a second one breaks them.
if (!document.querySelector('[wire\\:id]')) {
    window.Alpine = Alpine;
    Alpine.start();
}
