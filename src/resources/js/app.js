import './cmi-charts';
import './cmi-personalization';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        const targetId = button.getAttribute('data-toggle-password');
        const input = targetId ? document.getElementById(targetId) : null;
        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!showing));
            const labelEl = button.querySelector('[data-toggle-label]');
            if (labelEl) {
                labelEl.textContent = showing ? 'Mostrar contraseña' : 'Ocultar contraseña';
                button.querySelector('[data-icon-show]')?.classList.toggle('hidden', !showing);
                button.querySelector('[data-icon-hide]')?.classList.toggle('hidden', showing);
            } else {
                button.textContent = showing ? 'Mostrar' : 'Ocultar';
            }
        });
    });

    // Detección de soporte para transiciones discretas de salida en top-layer (Firefox/Safari fallback).
    let supportsDisplayTransition;
    const canTransitionDisplay = () => {
        if (supportsDisplayTransition !== undefined) {
            return supportsDisplayTransition;
        }
        if (!window.CSS?.supports?.('transition-behavior', 'allow-discrete') || !document.body) {
            return false;
        }
        const probe = document.createElement('div');
        probe.style.cssText = 'transition: display 1s allow-discrete !important; display: block;';
        document.body.appendChild(probe);
        getComputedStyle(probe).display;
        probe.style.display = 'none';
        supportsDisplayTransition = getComputedStyle(probe).display === 'block';
        probe.remove();
        return supportsDisplayTransition;
    };

    const supportsTopLayerExit = () => window.CSS?.supports?.('overlay', 'auto') && canTransitionDisplay();

    const closeDialog = async (dialog, returnValue = 'cancel') => {
        if (!(dialog instanceof HTMLDialogElement) || !dialog.open) {
            return;
        }

        if (!supportsTopLayerExit()) {
            dialog.setAttribute('data-closing', '');
            const animations = dialog.getAnimations({ subtree: true });
            if (animations.length > 0) {
                await Promise.race([
                    Promise.allSettled(animations.map((animation) => animation.finished)),
                    new Promise((resolve) => setTimeout(resolve, 400)),
                ]);
            }
            if (!dialog.hasAttribute('data-closing')) {
                return;
            }
            dialog.removeAttribute('data-closing');
        }

        dialog.close(returnValue);
    };

    const supportsClosedBy = 'closedBy' in HTMLDialogElement.prototype;

    document.querySelectorAll('dialog').forEach((dialog) => {
        if (!(dialog instanceof HTMLDialogElement)) {
            return;
        }

        // Fallback de light-dismiss para navegadores sin closedby="any" (Safari).
        if (!supportsClosedBy && dialog.getAttribute('closedby') === 'any') {
            dialog.addEventListener('click', (event) => {
                if (event.target !== dialog) {
                    return;
                }
                const rect = dialog.getBoundingClientRect();
                const inside =
                    rect.top <= event.clientY &&
                    event.clientY <= rect.top + rect.height &&
                    rect.left <= event.clientX &&
                    event.clientX <= rect.left + rect.width;
                if (!inside) {
                    closeDialog(dialog, 'cancel');
                }
            });
        }

        // Anima el cierre nativo (tecla Esc o light-dismiss) en navegadores sin overlay/allow-discrete.
        dialog.addEventListener('cancel', (event) => {
            if (!supportsTopLayerExit()) {
                event.preventDefault();
                closeDialog(dialog, 'cancel');
            }
        });
    });

    document.querySelectorAll('[data-open-dialog]').forEach((button) => {
        const dialogId = button.getAttribute('data-open-dialog');
        const dialog = dialogId ? document.getElementById(dialogId) : null;
        if (!(dialog instanceof HTMLDialogElement)) {
            return;
        }

        button.addEventListener('click', () => {
            if (!dialog.open) {
                dialog.removeAttribute('data-closing');
                dialog.showModal();
            }
        });
    });

    document.querySelectorAll('[data-close-dialog]').forEach((button) => {
        const dialogId = button.getAttribute('data-close-dialog');
        const dialog = dialogId ? document.getElementById(dialogId) : null;
        if (!(dialog instanceof HTMLDialogElement)) {
            return;
        }

        button.addEventListener('click', () => {
            closeDialog(dialog, 'cancel');
        });
    });

    // Reabre el diálogo cuyo formulario volvió con errores de validación.
    document.querySelectorAll('dialog[data-open-on-load]').forEach((dialog) => {
        if (dialog instanceof HTMLDialogElement && !dialog.open) {
            dialog.showModal();
        }
    });

    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const sidebarNav = document.getElementById('navegacion-principal');
    if (sidebarToggle && sidebarNav) {
        sidebarToggle.addEventListener('click', () => {
            const expanded = sidebarToggle.getAttribute('aria-expanded') === 'true';
            sidebarToggle.setAttribute('aria-expanded', String(!expanded));
            sidebarNav.classList.toggle('hidden', expanded);
        });
    }
});
