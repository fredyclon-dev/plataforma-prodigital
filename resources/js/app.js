import './bootstrap';
import Alpine from 'alpinejs';
import { initGalleryLightboxes } from './gallery-lightbox';

window.Alpine = Alpine;
Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initGalleryLightboxes);
} else {
    initGalleryLightboxes();
}
