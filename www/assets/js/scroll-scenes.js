document.addEventListener('DOMContentLoaded', () => {
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (calm.matches) {
        return;
    }

    // Texte qui s'imprime à l'encre : chaque mot devient un <span> numéroté, le CSS l'allume selon --p.
    // Le texte reste du texte (lecteurs d'écran, traduction, copier-coller) : seuls des <span> sont ajoutés.
    document.querySelectorAll('[data-ink-words]').forEach((container) => {
        const walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT);
        const nodes = [];
        while (walker.nextNode()) {
            nodes.push(walker.currentNode);
        }

        let index = 0;
        nodes.forEach((node) => {
            const fragment = document.createDocumentFragment();
            node.textContent.split(/(\s+)/).forEach((part) => {
                if (part === '') {
                    return;
                }
                if (/^\s+$/.test(part)) {
                    fragment.append(part);
                    return;
                }
                const word = document.createElement('span');
                word.className = 'ink-word';
                word.style.setProperty('--i', String(index));
                word.textContent = part;
                fragment.append(word);
                index += 1;
            });
            node.replaceWith(fragment);
        });

        container.style.setProperty('--n', String(index));
        container.classList.add('is-split');
    });

    // Progression 0 → 1 de chaque élément [data-progress], remontée de la page = animation à l'envers.
    // - par défaut : 0 quand son haut atteint « start » (fraction de la hauteur d'écran), 1 quand son bas remonte à « end » ;
    // - data-progress-edge="top" : seul son haut compte (de « start » à « end »), pour un élément plus haut que l'écran ;
    // - data-progress="pin" : scène figée, 0 quand son étage [data-progress-stage] se fige, 1 quand il repart.
    const readItems = () => Array.from(document.querySelectorAll('[data-progress]')).map((element) => ({
        element,
        stage: element.dataset.progress === 'pin' ? element.querySelector('[data-progress-stage]') : null,
        topOnly: element.dataset.progressEdge === 'top',
        start: Number(element.dataset.progressStart ?? 0.9),
        end: Number(element.dataset.progressEnd ?? 0.5),
    }));

    let items = readItems();
    let frame = 0;

    const progressOf = ({ element, stage, topOnly, start, end }, viewport) => {
        const box = element.getBoundingClientRect();
        if (stage) {
            const distance = box.height - stage.offsetHeight;
            const pinTop = parseFloat(getComputedStyle(stage).top) || 0;
            return distance > 0 ? (pinTop - box.top) / distance : 1;
        }
        return (start * viewport - box.top) / ((start - end) * viewport + (topOnly ? 0 : box.height));
    };

    const render = () => {
        frame = 0;
        const viewport = window.innerHeight;
        items.forEach((item) => {
            const p = Math.min(1, Math.max(0, progressOf(item, viewport)));
            item.element.style.setProperty('--p', p.toFixed(4));
        });
    };

    const schedule = () => {
        if (!frame) {
            frame = requestAnimationFrame(render);
        }
    };

    // Pièces ajoutées par « Voir plus de réalisations » : elles entrent dans la liste dès leur insertion.
    new MutationObserver(() => {
        items = readItems();
        schedule();
    }).observe(document.querySelector('main') ?? document.body, { childList: true, subtree: true });

    document.documentElement.classList.add('has-scroll-scenes');
    render();
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
});
