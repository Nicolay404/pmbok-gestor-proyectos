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
            button.textContent = showing ? 'Mostrar' : 'Ocultar';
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
            dialog.close('cancel');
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
