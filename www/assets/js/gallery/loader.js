// Chargement des pièces suivantes (« Voir plus ») et filtres par catégorie, à partir des fragments HTML du serveur.
const BUSY_CLASSES = ['is-filtering', 'is-loading-more'];

const format = (template, values) => template.replace(/%(\w+)%/g, (match, key) => (key in values ? String(values[key]) : match));

export function createLoader({ gallery, grid, initialMeta }) {
    const status = gallery.querySelector('[data-gallery-status]');
    const empty = gallery.querySelector('[data-gallery-empty]');
    const more = gallery.querySelector('[data-gallery-more]');
    const moreLink = gallery.querySelector('[data-gallery-more-link]');
    const remainingLabel = gallery.querySelector('[data-gallery-remaining]');
    const filters = Array.from(gallery.querySelectorAll('[data-filter]'));
    const subfilterRows = Array.from(gallery.querySelectorAll('[data-subfilters]'));
    const ink = gallery.querySelector('[data-filters-ink]');
    // Textes et adresses fournis par la page, dans sa langue : data-i18n-*, data-fragment-url, data-home-url.
    const text = gallery.dataset;
    const state = { total: 0, nextFragment: '' };
    let pending = null;
    let shownFilter = filters.find((filter) => filter.hasAttribute('aria-current')) || null;

    const cards = () => Array.from(grid.querySelectorAll('[data-specimen]'));

    const applyMeta = (meta) => {
        const shown = Number(meta.dataset.shown);
        const remaining = Number(meta.dataset.remaining);
        state.total = Number(meta.dataset.total);
        state.nextFragment = meta.dataset.nextFragment;
        status.textContent = format(text.i18nShown, { shown, total: state.total });
        empty.hidden = state.total > 0;
        more.hidden = state.nextFragment === '';
        moreLink.href = meta.dataset.nextHref || '#galerie';
        if (remainingLabel) {
            remainingLabel.textContent = format(remaining > 1 ? text.i18nRemainingMany : text.i18nRemainingOne, { n: remaining });
        }
    };

    // Trait d'encre sous l'onglet de la catégorie choisie (ou « Tout ») ; il glisse d'un onglet à l'autre (CSS).
    const placeInk = () => {
        const tab = filters.find((filter) => filter.classList.contains('filters__tab')
            && (filter.hasAttribute('aria-current') || filter.classList.contains('is-open')));
        if (!ink || !tab) {
            return;
        }
        ink.style.width = `${tab.offsetWidth}px`;
        ink.style.translate = `${tab.offsetLeft}px ${tab.offsetTop + tab.offsetHeight + 6}px`;
        ink.style.opacity = '1';
    };

    // Filtre choisi, et sa catégorie : onglet « ouvert » et rangée de ses sous-catégories affichée.
    const setCurrentFilter = (current) => {
        const category = current ? current.dataset.category : '';
        subfilterRows.forEach((row) => {
            row.hidden = row.dataset.subfilters !== category;
        });
        filters.forEach((filter) => {
            filter.classList.toggle('is-open', category !== '' && filter.dataset.filter === category);
            if (filter === current) {
                filter.setAttribute('aria-current', 'true');
            } else {
                filter.removeAttribute('aria-current');
            }
        });
        placeInk();
    };

    // Une seule requête à la fois : un nouveau filtre annule la précédente (le dernier clic gagne).
    const load = async (url, render, busyClass) => {
        if (pending) {
            pending.abort();
        }
        const controller = new AbortController();
        pending = controller;
        gallery.classList.remove(...BUSY_CLASSES);
        gallery.classList.add(busyClass);
        grid.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, { headers: { Accept: 'text/html' }, signal: controller.signal });
            if (!response.ok) {
                throw new Error(`Galerie : réponse HTTP ${response.status} pour ${url}`);
            }

            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const meta = fragment.querySelector('[data-gallery-meta]');
            if (!meta) {
                throw new Error('Galerie : fragment sans métadonnées.');
            }

            render(Array.from(fragment.querySelectorAll('[data-specimen-item]')));
            applyMeta(meta);
            return true;
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error(error);
                status.textContent = text.i18nLoadError;
            }
            return false;
        } finally {
            if (pending === controller) {
                pending = null;
                gallery.classList.remove(...BUSY_CLASSES);
                grid.removeAttribute('aria-busy');
            }
        }
    };

    const loadMore = () => {
        if (pending || state.nextFragment === '') {
            return Promise.resolve(false);
        }
        return load(state.nextFragment, (items) => grid.append(...items), 'is-loading-more');
    };

    moreLink.addEventListener('click', async (event) => {
        event.preventDefault();
        const firstNewIndex = cards().length;
        if (await loadMore()) {
            const firstNew = cards()[firstNewIndex];
            if (firstNew) {
                firstNew.focus({ preventScroll: true });
            }
        }
    });

    filters.forEach((link) => {
        link.addEventListener('click', async (event) => {
            event.preventDefault();
            if (link === shownFilter && !pending) {
                return;
            }

            setCurrentFilter(link);
            const query = link.dataset.filter ? `?style=${encodeURIComponent(link.dataset.filter)}` : '';
            const loaded = await load(`${text.fragmentUrl}${query}`, (items) => grid.replaceChildren(...items), 'is-filtering');

            if (loaded) {
                shownFilter = link;
                history.replaceState(null, '', `${text.homeUrl}${query}#galerie`);
            } else if (!pending) {
                setCurrentFilter(shownFilter);
            }
        });
    });

    applyMeta(initialMeta);

    if (ink) {
        ink.closest('.filters').classList.add('has-ink');
        placeInk();
        // La police gothique change la largeur des onglets une fois chargée ; la fenêtre aussi.
        document.fonts.ready.then(placeInk);
        window.addEventListener('resize', placeInk);
    }

    return {
        loadMore,
        hasMore: () => state.nextFragment !== '',
        total: () => state.total,
    };
}
