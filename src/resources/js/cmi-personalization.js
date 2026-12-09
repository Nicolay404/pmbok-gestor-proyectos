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

            if (triggerButton instanceof HTMLButtonElement) {
                if (triggerButton.disabled) {
                    const fallbackSelector = direction < 0 ? '[data-move-down]' : '[data-move-up]';
                    const fallback = item.querySelector(fallbackSelector);
                    if (fallback instanceof HTMLButtonElement && !fallback.disabled) {
                        fallback.focus();
                    }
                } else {
                    triggerButton.focus();
                }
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
                const moved = draggedItem;
                moved.classList.remove('opacity-60');
                draggedItem = null;
                const items = Array.from(list.querySelectorAll('[data-widget-item]'));
                const index = items.indexOf(moved);
                if (index >= 0) {
                    const title = moved.getAttribute('data-widget-title') || 'Bloque';
                    announce(`${title} movido a la posición ${index + 1} de ${items.length}.`);
                }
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

/**
 * Confirmación accesible mediante `<dialog>` nativo para acciones de reinicio o eliminación en el CMI (Nielsen #5, WCAG 2.4.3).
 */
function initCmiConfirmDialogs() {
    const forms = document.querySelectorAll('form[data-cmi-confirm]');
    if (forms.length === 0 || typeof HTMLDialogElement === 'undefined') {
        return;
    }

    const dialog = document.createElement('dialog');
    dialog.id = 'cmi-confirm-dialog';
    dialog.setAttribute('aria-labelledby', 'cmi-confirm-title');
    dialog.setAttribute('aria-describedby', 'cmi-confirm-message');
    dialog.className = 'm-auto w-full max-w-md rounded-tarjeta border border-borde bg-superficie p-6 text-texto shadow-lg backdrop:bg-texto/40';
    dialog.innerHTML = `
        <h2 id="cmi-confirm-title" class="text-base font-bold text-texto">Confirmar acción</h2>
        <p id="cmi-confirm-message" class="mt-2 text-sm text-texto-secundario"></p>
        <div class="mt-5 flex flex-wrap justify-end gap-2">
            <button type="button" data-cmi-cancel class="inline-flex min-h-11 items-center rounded-full border border-borde bg-superficie px-4 text-sm font-semibold text-texto transition hover:bg-fondo">
                Cancelar
            </button>
            <button type="button" data-cmi-accept class="inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-4 text-sm font-semibold text-white transition hover:opacity-90">
                Confirmar
            </button>
        </div>
    `;
    document.body.appendChild(dialog);

    const messageEl = dialog.querySelector('#cmi-confirm-message');
    const cancelBtn = dialog.querySelector('[data-cmi-cancel]');
    const acceptBtn = dialog.querySelector('[data-cmi-accept]');

    let pendingForm = null;
    let triggerEl = null;

    const closeDialog = () => {
        if (dialog.open) {
            dialog.close();
        }
        if (triggerEl instanceof HTMLElement) {
            triggerEl.focus();
        }
        pendingForm = null;
        triggerEl = null;
    };

    cancelBtn?.addEventListener('click', closeDialog);
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeDialog();
    });

    acceptBtn?.addEventListener('click', () => {
        const formToSubmit = pendingForm;
        if (dialog.open) {
            dialog.close();
        }
        pendingForm = null;
        triggerEl = null;
        if (formToSubmit instanceof HTMLFormElement) {
            formToSubmit.dataset.cmiConfirmed = 'true';
            formToSubmit.submit();
        }
    });

    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.cmiConfirmed === 'true') {
                return;
            }
            event.preventDefault();
            pendingForm = form;
            triggerEl = event.submitter instanceof HTMLElement ? event.submitter : document.activeElement;
            if (messageEl) {
                messageEl.textContent = form.getAttribute('data-cmi-confirm') || '¿Confirmas esta acción?';
            }
            dialog.showModal();
            if (cancelBtn instanceof HTMLButtonElement) {
                cancelBtn.focus();
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initCmiPersonalization();
    initCmiConfirmDialogs();
});
