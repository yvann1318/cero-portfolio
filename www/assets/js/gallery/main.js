// Point d'entrée de la galerie (module ES, chargé par home.html.twig) : chargement des pièces, visionneuse.
import { createLoader } from './loader.js';
import { createViewer } from './viewer.js';

const gallery = document.querySelector('[data-gallery]');
const grid = gallery ? gallery.querySelector('[data-gallery-grid]') : null;
const initialMeta = gallery ? gallery.querySelector('[data-gallery-meta]') : null;
const viewerElement = document.querySelector('[data-viewer]');

if (gallery && grid && initialMeta) {
    const loader = createLoader({ gallery, grid, initialMeta });

    // Sans visionneuse, les cases restent de simples liens vers l'image en grand.
    if (viewerElement) {
        const viewer = createViewer({ viewer: viewerElement, gallery, grid, loader });

        grid.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-specimen]');
            if (trigger) {
                event.preventDefault();
                viewer.open(trigger);
            }
        });
    }
}
