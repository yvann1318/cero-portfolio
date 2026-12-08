// Chargé de façon bloquante dans <head> : l'œil couvre l'écran dès le premier affichage, avant opening.js (différé).
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.documentElement.classList.add('opening-pending');
}
