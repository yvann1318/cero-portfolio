// Visionneuse plein écran : <dialog> natif (Échap, focus piégé puis rendu à la carte), précédent / suivant,
// balayage, partage par lien ?photo=id, ouverture et fermeture en agrandissement depuis la case.
const EASE = 'cubic-bezier(0.2, 0.7, 0.2, 1)';

export function createViewer({ viewer, gallery, grid, loader }) {
    const stage = viewer.querySelector('[data-viewer-stage]');
    const viewerImage = viewer.querySelector('[data-viewer-image]');
    const viewerLabel = viewer.querySelector('[data-viewer-label]');
    const viewerDate = viewer.querySelector('[data-viewer-date]');
    const viewerCount = viewer.querySelector('[data-viewer-count]');
    const prevButton = viewer.querySelector('[data-viewer-prev]');
    const nextButton = viewer.querySelector('[data-viewer-next]');
    const closeButton = viewer.querySelector('[data-viewer-close]');
    const shareButton = viewer.querySelector('[data-viewer-share]');
    const shareStatus = viewer.querySelector('[data-viewer-share-status]');
    const text = gallery.dataset;
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
    // Index dans la grille ; -1 pour une pièce partagée qui n'y est pas encore chargée.
    let current = -1;
    let loadToken = 0;
    let closing = false;
    // Fin de l'animation d'ouverture : la pleine résolution attend, pour que l'image ne change pas de taille en cours de route.
    let settled = Promise.resolve();

    const cards = () => Array.from(grid.querySelectorAll('[data-specimen]'));

    // Agrandissement depuis la case : l'image part de la case (même cadrage carré) et grandit jusqu'à sa place,
    // le fond s'assombrit, puis légende et boutons apparaissent. À la fermeture, le même chemin à l'envers.
    // Mouvement réduit, ou pièce absente de la grille : simple fondu.
    const morph = (trigger, opening) => {
        const box = viewerImage.getBoundingClientRect();
        const tile = trigger ? trigger.getBoundingClientRect() : null;
        const fill = opening ? 'none' : 'forwards';

        if (calm.matches || !tile || !box.width || !box.height) {
            return viewer.animate({ opacity: opening ? [0, 1] : [1, 0] }, { duration: 300, easing: 'ease', fill })
                .finished.catch(() => undefined);
        }

        // Échelle « cover » : l'image réduite couvre la case, le clip-path la recadre en carré comme dans la grille.
        const scale = Math.max(tile.width / box.width, tile.height / box.height);
        const insetX = (box.width - tile.width / scale) / 2;
        const insetY = (box.height - tile.height / scale) / 2;
        const dx = tile.left + tile.width / 2 - (box.left + box.width / 2);
        const dy = tile.top + tile.height / 2 - (box.top + box.height / 2);
        const small = { transform: `translate(${dx}px, ${dy}px) scale(${scale})`, clipPath: `inset(${insetY}px ${insetX}px)` };
        const large = { transform: 'none', clipPath: 'inset(0px 0px)' };
        const backdrop = getComputedStyle(viewer).backgroundColor;
        const duration = opening ? 550 : 450;

        trigger.style.visibility = 'hidden';
        const animations = [
            viewerImage.animate(opening ? [small, large] : [large, small], { duration, easing: EASE, fill }),
            viewer.animate(
                { backgroundColor: opening ? ['transparent', backdrop] : [backdrop, 'transparent'] },
                { duration, easing: 'ease', fill },
            ),
            ...Array.from(viewer.querySelectorAll('.viewer__caption, .viewer__close, .viewer__nav')).map((element) => element.animate(
                { opacity: opening ? [0, 1] : [1, 0] },
                { duration: opening ? 300 : 150, delay: opening ? duration * 0.6 : 0, easing: 'ease', fill: opening ? 'backwards' : 'forwards' },
            )),
        ];

        // Une animation annulée rejette sa promesse : on l'absorbe pour que l'ouverture et la fermeture aboutissent.
        return Promise.all(animations.map((animation) => animation.finished)).catch(() => undefined).finally(() => {
            if (opening) {
                trigger.style.visibility = '';
            }
        });
    };

    const pieceFrom = (trigger) => {
        const thumb = trigger.querySelector('img');
        return {
            id: trigger.dataset.id,
            full: trigger.dataset.full,
            thumb: thumb.currentSrc || thumb.src,
            alt: thumb.alt,
            label: trigger.dataset.label,
            date: trigger.dataset.date,
        };
    };

    const urlFor = (pieceId) => {
        const url = new URL(window.location.href);
        if (pieceId) {
            url.searchParams.set('photo', pieceId);
            url.hash = '';
        } else {
            url.searchParams.delete('photo');
            url.hash = 'galerie';
        }
        return url;
    };

    const render = (piece, index) => {
        const items = cards();
        const token = ++loadToken;
        current = index;
        viewerImage.src = piece.thumb;
        viewerImage.alt = piece.alt;
        viewerImage.classList.add('is-loading');
        viewerLabel.textContent = piece.label;
        viewerDate.textContent = piece.date;
        viewerCount.textContent = index >= 0 ? `${index + 1} / ${loader.total()}` : '';
        shareStatus.textContent = '';
        prevButton.setAttribute('aria-disabled', String(index <= 0));
        nextButton.setAttribute('aria-disabled', String(index < 0 || (index === items.length - 1 && !loader.hasMore())));
        history.replaceState(history.state, '', urlFor(piece.id));

        // La miniature (déjà en cache) s'affiche floutée tout de suite ; la pleine résolution la remplace.
        // Événement load plutôt que decode() : decode() reste en attente tant que l'onglet est masqué.
        const full = new Image();
        full.addEventListener('load', async () => {
            await settled;
            if (token !== loadToken) {
                return;
            }
            viewerImage.src = full.src;
            viewerImage.classList.remove('is-loading');
            [items[index - 1], items[index + 1]].forEach((neighbour) => {
                if (index >= 0 && neighbour) {
                    new Image().src = neighbour.dataset.full;
                }
            });
        });
        full.addEventListener('error', () => {
            console.error(`Galerie : image pleine résolution indisponible (${full.src})`);
            if (token === loadToken) {
                viewerImage.classList.remove('is-loading');
            }
        });
        full.src = piece.full;
    };

    // Pièce suivante ou précédente : l'image arrive en glissant du côté où l'on va, en fondu.
    const show = (index, direction) => {
        const trigger = cards()[index];
        if (!trigger) {
            return;
        }
        render(pieceFrom(trigger), index);
        if (!calm.matches) {
            viewerImage.animate(
                [{ opacity: 0, transform: `translateX(${direction * 2}rem)` }, { opacity: 1, transform: 'none' }],
                { duration: 400, easing: EASE },
            );
        }
    };

    // La miniature est déjà en cache, mais l'image de la visionneuse n'a sa taille qu'une fois chargée : sans elle,
    // pas d'agrandissement à calculer. Attente plafonnée, pour ne jamais bloquer l'ouverture.
    const imageReady = () => (viewerImage.complete ? Promise.resolve() : new Promise((resolve) => {
        viewerImage.addEventListener('load', resolve, { once: true });
        viewerImage.addEventListener('error', resolve, { once: true });
        setTimeout(resolve, 400);
    }));

    const openPiece = async (piece, index, trigger, addHistoryEntry) => {
        closing = false;
        if (addHistoryEntry) {
            history.pushState({ viewer: true }, '', urlFor(piece.id));
        }
        render(piece, index);
        await imageReady();
        viewer.showModal();
        closeButton.focus();
        settled = morph(trigger, true);
        await settled;
    };

    const finishClose = async () => {
        if (closing || !viewer.open) {
            return;
        }

        closing = true;
        const trigger = current >= 0 ? cards()[current] : null;
        if (trigger) {
            trigger.scrollIntoView({ block: 'nearest', behavior: 'instant' });
        }
        await morph(trigger, false);
        viewer.close();
        // Les animations de fermeture restent figées sur leur dernière image jusqu'ici : on les retire, visionneuse fermée.
        viewer.getAnimations({ subtree: true }).forEach((animation) => animation.cancel());
        closing = false;
        if (trigger) {
            trigger.style.visibility = '';
            trigger.focus({ preventScroll: true });
        } else {
            gallery.scrollIntoView({ block: 'start', behavior: 'instant' });
        }
    };

    // Si l'ouverture a ajouté une entrée d'historique, fermer revient en arrière :
    // le geste « retour » du téléphone ferme la visionneuse au lieu de quitter le site.
    const requestClose = () => {
        if (history.state && history.state.viewer) {
            history.back();
            return;
        }
        history.replaceState(null, '', urlFor(null));
        finishClose();
    };

    window.addEventListener('popstate', () => {
        if (viewer.open && !(history.state && history.state.viewer)) {
            finishClose();
        }
    });

    const step = async (direction) => {
        const target = current + direction;
        if (current < 0 || target < 0) {
            return;
        }
        if (target >= cards().length && (!loader.hasMore() || !(await loader.loadMore()))) {
            return;
        }
        show(target, direction);
    };

    closeButton.addEventListener('click', requestClose);
    prevButton.addEventListener('click', () => step(-1));
    nextButton.addEventListener('click', () => step(1));

    viewer.addEventListener('cancel', (event) => {
        event.preventDefault();
        requestClose();
    });

    viewer.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
            event.preventDefault();
            step(event.key === 'ArrowRight' ? 1 : -1);
        }
    });

    // Partage natif sur téléphone (feuille de partage), copie du lien ailleurs.
    shareButton.addEventListener('click', async () => {
        const url = window.location.href;
        try {
            if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
                await navigator.share({ title: document.title, url });
                return;
            }
            await navigator.clipboard.writeText(url);
            shareStatus.textContent = text.i18nCopied;
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error(error);
                shareStatus.textContent = text.i18nCopyFailed;
            }
        }
    });

    let swipeStartX = null;
    let swiped = false;

    stage.addEventListener('pointerdown', (event) => {
        swipeStartX = event.clientX;
        swiped = false;
    });

    stage.addEventListener('pointerup', (event) => {
        if (swipeStartX === null) {
            return;
        }
        const distance = event.clientX - swipeStartX;
        swipeStartX = null;
        if (Math.abs(distance) > 50) {
            swiped = true;
            step(distance < 0 ? 1 : -1);
        }
    });

    // Un clic dans le vide (hors image et légende) referme ; un balayage ne compte pas comme clic.
    stage.addEventListener('click', (event) => {
        if (!swiped && event.target !== viewerImage && !event.target.closest('figcaption')) {
            requestClose();
        }
        swiped = false;
    });

    // Lien partagé ?photo=id : la visionneuse s'ouvre d'emblée sur la pièce.
    const sharedId = viewer.dataset.sharedId;
    if (sharedId) {
        const sharedTrigger = grid.querySelector(`[data-specimen][data-id="${CSS.escape(sharedId)}"]`);
        if (sharedTrigger) {
            sharedTrigger.scrollIntoView({ block: 'center', behavior: 'instant' });
            openPiece(pieceFrom(sharedTrigger), cards().indexOf(sharedTrigger), sharedTrigger, false);
        } else {
            openPiece({
                id: sharedId,
                full: viewer.dataset.sharedFull,
                thumb: viewer.dataset.sharedThumb,
                alt: viewer.dataset.sharedAlt,
                label: viewer.dataset.sharedLabel,
                date: viewer.dataset.sharedDate,
            }, -1, null, false);
        }
    }

    return {
        open(trigger) {
            openPiece(pieceFrom(trigger), cards().indexOf(trigger), trigger, true);
        },
    };
}
