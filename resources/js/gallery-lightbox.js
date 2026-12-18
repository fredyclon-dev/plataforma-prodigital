/**
 * Lightbox accesible sin dependencias externas para galerías públicas.
 * Soporta botones anterior/siguiente, teclado (Escape, ArrowLeft, ArrowRight)
 * y cierre al pulsar fuera de la imagen.
 */
export function initGalleryLightboxes() {
    const roots = document.querySelectorAll('[data-gallery-lightbox-root]');

    roots.forEach((root) => {
        if (root.dataset.lightboxBound === 'true') {
            return;
        }
        root.dataset.lightboxBound = 'true';

        const triggers = Array.from(root.querySelectorAll('[data-lightbox-trigger]'));
        const dialog = root.querySelector('[data-gallery-lightbox]');

        if (!dialog || triggers.length === 0) {
            return;
        }

        const imageEl = dialog.querySelector('[data-lightbox-image]');
        const captionEl = dialog.querySelector('[data-lightbox-caption]');
        const counterEl = dialog.querySelector('[data-lightbox-counter]');
        const closeBtn = dialog.querySelector('[data-lightbox-close]');
        const prevBtn = dialog.querySelector('[data-lightbox-prev]');
        const nextBtn = dialog.querySelector('[data-lightbox-next]');

        let currentIndex = 0;
        let lastFocusedElement = null;

        const items = triggers.map((trigger) => {
            const img = trigger.querySelector('img');

            return {
                src: trigger.getAttribute('href') || img?.getAttribute('src') || '',
                alt: img?.getAttribute('alt') || trigger.getAttribute('aria-label') || 'Imagen de galería',
            };
        });

        const render = () => {
            const item = items[currentIndex];
            if (!item) {
                return;
            }

            if (imageEl) {
                imageEl.src = item.src;
                imageEl.alt = item.alt;
            }

            if (captionEl) {
                captionEl.textContent = item.alt;
            }

            if (counterEl) {
                counterEl.textContent = `${currentIndex + 1} / ${items.length}`;
            }

            const hasMultiple = items.length > 1;
            if (prevBtn) {
                prevBtn.hidden = !hasMultiple;
            }
            if (nextBtn) {
                nextBtn.hidden = !hasMultiple;
            }
        };

        const open = (index, triggerEl) => {
            currentIndex = (index + items.length) % items.length;
            lastFocusedElement = triggerEl || document.activeElement;
            render();

            dialog.hidden = false;
            dialog.classList.remove('hidden');
            dialog.classList.add('flex');
            document.body.style.overflow = 'hidden';

            closeBtn?.focus();
        };

        const close = () => {
            if (dialog.hidden) {
                return;
            }

            dialog.hidden = true;
            dialog.classList.add('hidden');
            dialog.classList.remove('flex');
            document.body.style.overflow = '';

            if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
                lastFocusedElement.focus();
            }
        };

        const showPrev = () => {
            currentIndex = (currentIndex - 1 + items.length) % items.length;
            render();
        };

        const showNext = () => {
            currentIndex = (currentIndex + 1) % items.length;
            render();
        };

        triggers.forEach((trigger, index) => {
            trigger.addEventListener('click', (event) => {
                event.preventDefault();
                open(index, trigger);
            });
        });

        closeBtn?.addEventListener('click', close);
        prevBtn?.addEventListener('click', showPrev);
        nextBtn?.addEventListener('click', showNext);

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog || event.target.hasAttribute('data-lightbox-backdrop')) {
                close();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (dialog.hidden) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                close();
            } else if (event.key === 'ArrowLeft' && items.length > 1) {
                event.preventDefault();
                showPrev();
            } else if (event.key === 'ArrowRight' && items.length > 1) {
                event.preventDefault();
                showNext();
            }
        });
    });
}
