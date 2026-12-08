document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-upload-form]');
    const input = form ? form.querySelector('[data-upload-input]') : null;
    const list = form ? form.querySelector('[data-upload-list]') : null;
    const dropzone = form ? form.querySelector('[data-dropzone]') : null;
    const submit = form ? form.querySelector('[data-upload-submit]') : null;
    const token = form ? form.querySelector('input[name="csrf_token"]') : null;

    if (!form || !input || !list || !dropzone || !submit || !token) {
        return;
    }


    // Sous-catégories de la catégorie cochée seulement ; une sous-catégorie masquée est décochée (elle partirait sinon).
    const categoryInputs = Array.from(form.querySelectorAll('[data-upload-category]'));
    const subcategoryChoices = Array.from(form.querySelectorAll('[data-upload-subcategories] [data-category]'));
    const subcategoryHint = form.querySelector('[data-upload-subcategories-hint]');
    const syncSubcategories = () => {
        const checked = categoryInputs.find((input) => input.checked);
        const chosen = checked ? checked.value : '';
        subcategoryChoices.forEach((choice) => {
            choice.hidden = choice.dataset.category !== chosen;
            if (choice.hidden) {
                choice.querySelector('input').checked = false;
            }
        });
        if (subcategoryHint) {
            subcategoryHint.hidden = chosen !== '';
        }
    };
    categoryInputs.forEach((input) => input.addEventListener('change', syncSubcategories));
    syncSubcategories();

    let rows = [];

    const setState = (row, state, text) => {
        row.item.dataset.state = state;
        row.status.textContent = text;
    };

    // Aperçu immédiat de chaque photo choisie, avant tout envoi.
    const renderPreviews = () => {
        rows.forEach((row) => URL.revokeObjectURL(row.url));
        const files = Array.from(input.files || []);
        rows = files.map((file) => {
            const item = document.createElement('li');
            item.className = 'upload-item';
            const image = document.createElement('img');
            const url = URL.createObjectURL(file);
            image.src = url;
            image.alt = '';
            const status = document.createElement('span');
            status.className = 'upload-item__status';
            item.append(image, status);
            const row = { file, item, status, url };
            setState(row, 'waiting', file.name);
            return row;
        });
        list.replaceChildren(...rows.map((row) => row.item));
        submit.textContent = files.length > 1 ? `Envoyer les ${files.length} photos` : 'Envoyer la photo';
    };

    input.addEventListener('change', renderPreviews);

    ['dragenter', 'dragover'].forEach((type) => {
        dropzone.addEventListener(type, (event) => {
            event.preventDefault();
            dropzone.classList.add('is-dragover');
        });
    });
    ['dragleave', 'drop'].forEach((type) => {
        dropzone.addEventListener(type, () => dropzone.classList.remove('is-dragover'));
    });
    dropzone.addEventListener('drop', (event) => {
        event.preventDefault();
        if (event.dataTransfer && event.dataTransfer.files.length > 0) {
            input.files = event.dataTransfer.files;
            renderPreviews();
        }
    });

    // Une photo par requête : chaque envoi reste sous la limite de taille du serveur, quel que soit le nombre de photos.
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (rows.length === 0) {
            input.click();
            return;
        }

        input.disabled = true;
        submit.disabled = true;
        let networkFailure = false;

        for (const [index, row] of rows.entries()) {
            setState(row, 'sending', `Envoi ${index + 1}/${rows.length}…`);
            const body = new FormData();
            body.append('csrf_token', token.value);
            body.append('images[]', row.file);
            body.append('style_id', form.elements.style_id.value);

            try {
                const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
                // Session expirée : l'admin répond 404, comme une page inexistante.
                if (response.status === 404) {
                    rows.slice(index).forEach((pending) => setState(pending, 'error', 'Session expirée : reconnecte-toi'));
                    networkFailure = true;
                    break;
                }
                if (!response.ok) {
                    throw new Error(`Réponse HTTP ${response.status}`);
                }
                const result = await response.json();
                if (result.added > 0) {
                    setState(row, 'done', 'Ajoutée');
                } else {
                    setState(row, 'error', result.errors[0] || 'Refusée');
                }
            } catch (error) {
                console.error(error);
                networkFailure = true;
                setState(row, 'error', 'Échec de l\'envoi, réessaie');
            }
        }

        // Le serveur a gardé le bilan en session : on recharge pour l'afficher avec les nouvelles photos.
        // En cas de coupure réseau, ce bilan est incomplet : on laisse les états détaillés à l'écran.
        if (!networkFailure) {
            window.location.assign('/admin/galerie');
            return;
        }
        input.disabled = false;
        submit.disabled = false;
        window.dispatchEvent(new CustomEvent('admin:toast', {
            detail: { message: 'Certaines photos n\'ont pas pu être envoyées. Vérifie ta connexion puis réessaie.', type: 'error' },
        }));
    });
});
