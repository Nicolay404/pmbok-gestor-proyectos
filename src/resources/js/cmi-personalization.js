/**
 * Personalización accesible del tablero CMI (spec 010, WCAG 2.2 criterio 2.5.7).
 * Permite reordenar bloques con teclado ("Mover antes" / "Mover después") y mediante arrastre opcional con puntero,
 * anunciando cada cambio en una región `aria-live="polite"`.
 */
function initCmiPersonalization() {
    const containers = document.querySelectorAll('[data-cmi-sortable-list]');
    if (containers.length === 0) {
        return;
    }

    containers.forEach((list) => {
        const announcerId = list.getAttribute('data-announcer-id');
        const announcer = announcerId ? document.getElementById(announcerId) : null;
        let draggedItem = null;

        const syncOrderInputs = () => {
            const items = Array.from(list.querySelectorAll('[data-widget-item]'));
            items.forEach((item, index) => {
                const orderInput = item.querySelector('[data-widget-order]');
                if (orderInput instanceof HTMLInputElement) {
                    orderInput.value = String(index + 1);
                }

                const upBtn = item.querySelector('[data-move-up]');
                const downBtn = item.querySelector('[data-move-down]');
                if (upBtn instanceof HTMLButtonElement) {
                    upBtn.disabled = index === 0;
                }
                if (downBtn instanceof HTMLButtonElement) {
                    downBtn.disabled = index === items.length - 1;
                }
            });
        };

        const announce = (message) => {
            if (announcer) {
                announcer.textContent = '';
                window.setTimeout(() => {
                    announcer.textContent = message;
                }, 20);
            }
        };

        const moveItem = (item, direction, triggerButton) => {
            const items = Array.from(list.querySelectorAll('[data-widget-item]'));
            const currentIndex = items.indexOf(item);
            const targetIndex = currentIndex + direction;

            if (targetIndex < 0 || targetIndex >= items.length) {
                return;
            }

            if (direction < 0) {
                list.insertBefore(item, items[targetIndex]);
            } else {
                list.insertBefore(items[targetIndex], item);
            }

            syncOrderInputs();

            const title = item.getAttribute('data-widget-title') || 'Bloque';
            announce(`${title} movido a la posición ${targetIndex + 1} de ${items.length}.`);

            if (triggerButton instanceof HTMLElement) {
                triggerButton.focus();
            }
        };

        list.addEventListener('click', (event) => {
            const target = event.target instanceof HTMLElement ? event.target.closest('button') : null;
            if (!target) {
                return;
            }

            const item = target.closest('[data-widget-item]');
            if (!item) {
                return;
            }

            if (target.hasAttribute('data-move-up')) {
                moveItem(item, -1, target);
            } else if (target.hasAttribute('data-move-down')) {
                moveItem(item, 1, target);
            }
        });

        list.addEventListener('dragstart', (event) => {
            const item = event.target instanceof HTMLElement ? event.target.closest('[data-widget-item]') : null;
            if (!item) {
                return;
            }
            draggedItem = item;
            item.classList.add('opacity-60');
        });

        list.addEventListener('dragend', () => {
            if (draggedItem) {
                draggedItem.classList.remove('opacity-60');
                draggedItem = null;
            }
        });

        list.addEventListener('dragover', (event) => {
            event.preventDefault();
            const target = event.target instanceof HTMLElement ? event.target.closest('[data-widget-item]') : null;
            if (!draggedItem || !target || target === draggedItem) {
                return;
            }

            const rect = target.getBoundingClientRect();
            const after = event.clientY > rect.top + rect.height / 2;
            if (after) {
                list.insertBefore(draggedItem, target.nextSibling);
            } else {
                list.insertBefore(draggedItem, target);
            }
            syncOrderInputs();
        });

        syncOrderInputs();
    });
}

document.addEventListener('DOMContentLoaded', initCmiPersonalization);
