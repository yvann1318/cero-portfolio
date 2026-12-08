document.addEventListener('DOMContentLoaded', () => {
    // Messages courts : affichés par le serveur après une redirection, ou par les îlots React via « admin:toast ».
    const toast = document.querySelector('[data-toast]');
    let toastTimer = 0;

    const showToast = (message, type = 'success') => {
        if (!toast) {
            return;
        }
        const text = document.createElement('span');
        text.className = `admin-toast__text admin-toast__text--${type === 'error' ? 'error' : 'success'}`;
        text.textContent = message;
        toast.replaceChildren(text);
        toast.hidden = false;
        window.clearTimeout(toastTimer);
        // Une erreur reste plus longtemps : il faut avoir le temps de la lire.
        toastTimer = window.setTimeout(() => {
            toast.hidden = true;
        }, type === 'error' ? 8000 : 4000);
    };

    if (toast && !toast.hidden) {
        toastTimer = window.setTimeout(() => {
            toast.hidden = true;
        }, 4000);
    }

    window.addEventListener('admin:toast', (event) => {
        showToast(event.detail.message, event.detail.type);
    });

    // Confirmation avant une action irréversible : <form data-confirm="Question ?" data-confirm-label="Supprimer">.
    const dialog = document.querySelector('[data-confirm-dialog]');
    if (dialog) {
        const message = dialog.querySelector('[data-confirm-message]');
        const confirmButton = dialog.querySelector('[data-confirm-button]');
        let pendingForm = null;

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === 'true') {
                return;
            }
            event.preventDefault();
            pendingForm = form;
            message.textContent = form.dataset.confirm;
            confirmButton.textContent = form.dataset.confirmLabel || 'Confirmer';
            dialog.showModal();
        });

        dialog.addEventListener('close', () => {
            if (dialog.returnValue === 'confirm' && pendingForm) {
                pendingForm.dataset.confirmed = 'true';
                pendingForm.requestSubmit();
            }
            pendingForm = null;
        });
    }

    // Afficher / masquer le mot de passe (utile au téléphone, où l'on tape à l'aveugle).
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.getAttribute('aria-controls') || '');
        const showIcon = button.querySelector('[data-password-icon="show"]');
        const hideIcon = button.querySelector('[data-password-icon="hide"]');
        const label = button.querySelector('[data-password-label]');
        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(visible));
            showIcon.hidden = visible;
            hideIcon.hidden = !visible;
            label.textContent = visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
        });
    });
});
