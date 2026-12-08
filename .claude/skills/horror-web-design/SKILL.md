---
name: horror-web-design
description: >-
  Direction artistique et règles de design du site du tatoueur @_cero_ttt (gothique, dark, horreur).
  À utiliser pour toute modification visuelle du site public : nouvelle section, refonte, animation,
  effet, couleur, typographie, mise en page, ou quand une page paraît générique. Ne s'applique pas à
  l'admin, dont le style reste sobre et fonctionnel.
---

# Design horreur du site @_cero_ttt

Le site doit avoir une identité aussi marquée que les tatouages du client, sans jamais voler la
vedette aux photos. Chaque choix visuel se justifie par l'univers du tatoueur (`docs/inspiration/`),
pas par une tendance. Avant toute nouvelle interface, propose la direction (ambiance, couleurs,
typographie, effets) et attends la validation, comme le demande CLAUDE.md.

## 1. L'identité existante : la prolonger, ne pas la remplacer

**Couleurs** : **noir et blanc seulement** (choix du client) : aucune couleur, on joue sur les nuances
de l'encre à l'os. Toujours les variables de `www/assets/css/tokens.css`, jamais de valeur en dur.
Contrastes mesurés sur le fond `#0a0a0a` :

| Variable | Valeur | Contraste | Usage autorisé |
|---|---|---|---|
| `--color-link-hover` (blanc) | `#ffffff` | 19,8:1 | liens au survol, accents les plus vifs, bordure de champ invalide (`--color-invalid`) |
| `--color-text` (os) | `#e8e2d6` | 15,4:1 | tout texte ; fond des boutons principaux (`--color-accent`), avec texte encre (`--color-on-accent`) |
| `--color-ornament` (cendre) | `#bdb7ad` | 9,9:1 | ornements : filets, coutures, barres d'encre, lettrine, chiffres romains ; aussi survol des boutons |
| `--color-text-muted` (fumée) | `#8f897f` | 5,7:1 | texte secondaire |
| `--graphite` | `#46423e` | 2,0:1 | lueurs et voiles décoratifs seulement (`rgb(var(--rgb-graphite) / …)`), jamais de texte |
| `--color-border` | `#2a2826` | 1,35:1 | séparations décoratives ; une bordure de champ de formulaire doit atteindre 3:1 |

Dans les dessins SVG, la seule nuance hors palette est le gris `#77716a` (anneau de pupille, coulures de
l'œil). Les messages d'erreur et de succès de l'admin gardent leurs couleurs (`--color-error`,
`--color-success`) : un signal fonctionnel pour le tatoueur, invisible des visiteurs.

**Typographie** : Pirata One (`--font-display`) pour les titres et le nom, Inter (`--font-body`) pour
tout le reste. Pirata One est illisible en petit : jamais pour un paragraphe, un formulaire ou un
texte de moins de 1,25 rem. Les polices sont hébergées sur le site (`www/assets/fonts/`).

**Motifs** (les réutiliser avant d'en inventer) :
- l'œil fourni par le client : version complète (dotwork, cils en clous, coulures) dans `www/assets/images/eye.svg` pour l'œil d'ouverture ; version allégée (sans dotwork, traits épaissis) pour les petites tailles : symbole `eye` de `ornaments.svg` (pied de page, admin) et logo de l'en-tête (regard qui suit la souris, paupière qui cligne) ;
- les points de suture (classe `.stitched`, fil `.scroll-thread`, animation `thread-sew`) ;
- les clous, que le tatoueur affectionne (symboles `nail` et `nail-dark` de `ornaments.svg`) : plantés entre les sections et dans la planche de flash de la présentation ;
- l'encre (symbole `ink-bars`, animations `hero-ink` et `hero-drip`, rideau à gouttes du menu mobile) ;
- les titres ornés (`.ornate-title`), la lampe qui vacille (`hero-lamp`), la croix `†` des listes.
- le squelette agrippé au pied de page (symbole `skeleton` de `www/assets/images/skeleton-footer.svg`, fourni par le client), dont les yeux suivent la souris.
- les créatures du tatoueur, détourées depuis ses planches (`www/assets/images/creatures/`, script `resources/generators/creatures-cutout.php`) : elles surgissent de derrière les boutons « Prendre rendez-vous » (`creature-lure.html.twig`, `creatures.css`). Seulement ses propres dessins, jamais ceux d'un autre artiste.
- ses planches en fond, « spectres dans les marges » (`.backdrop` dans `descent.css`, défilement par `backdrop.js`, calques générés par `resources/generators/backdrop-ink.php`) : les quatre planches se suivent dans chaque colonne, traits les plus noirs seulement, couleur os à 24 % (15 % sur téléphone), fondus vers le centre, défilement à environ la moitié de la vitesse de la page ; jamais d'aplat clair, jamais sur une photo.

## 2. Principes

Certains sont adaptés de Taste Skill (Leonxlnx, licence MIT), d'autres sont propres au projet.

1. **Les photos sont les héroïnes.** Les effets les encadrent (cadre, vignettage, fil), sans jamais
   les recouvrir ni les déformer. Jamais de banque d'images, ni d'illustration d'un autre artiste :
   seulement les pièces du tatoueur.
2. **Une seule identité visuelle.** Mêmes variables, mêmes motifs, mêmes marges gauche et droite sur
   toutes les sections. Un nouvel élément doit avoir l'air d'avoir toujours été là.
3. **« La descente » : un site à défilement mis en scène** (choix du client). Le défilement est une
   descente dans l'obscurité, sur le modèle de squadron42.com (la mécanique, jamais ses visuels) :
   des **scènes figées** en plein écran (`position: sticky` dans un conteneur haut) dont le défilement
   fait avancer l'animation, et reculer quand on remonte. La progression 0 → 1 est calculée par un
   petit script maison (voir `opening.js`) et transmise au CSS par des variables. Entre les scènes,
   des clous plantés et un grain de pointillés (dotwork) qui s'épaissit. Pas de bibliothèque de
   défilement adouci (Lenis et autres) : la molette et le doigt gardent leur vitesse normale. Le texte
   ne bouge plus une fois révélé : pas de parallaxe pendant la lecture.
4. **Des micro-interactions discrètes et utiles** : un lien ou une carte se soulève de 2 px, une photo
   zoome de 1,02 à 1,03 dans son cadre, un soulignement se « coud ». Tout ça au survol ou au focus,
   jamais de façon gratuite.
5. **Des frissons modérés** (choix du client). Deux ou trois « jump scares » par page au maximum,
   déclenchés à l'entrée d'une section, une seule fois par visite, brefs (moins d'une seconde) et
   purement visuels : œil géant qui s'ouvre, rangée de dents qui claque, ombre de main qui surgit d'un
   bord. Toujours construits à partir des motifs du site, jamais en imitant les dessins du tatoueur.
   Jamais de son, de contenu gore, ni de clignotement rapide. **Aucun frisson près de la zone de
   contact ni du formulaire**, qui restent calmes : c'est là que le visiteur réserve.
6. **Rien d'inventé** : ni avis, ni chiffres, ni clients, ni citations (Loi sur la protection du
   consommateur). Pas de texte bouche-trou en production.

## 3. Catalogue d'effets horreur adaptés au web

Chaque effet est en CSS (ou en JavaScript dans un fichier de `www/assets/js/`), avec sa version
« mouvement réduit », et n'anime que `transform`, `opacity`, `filter` ou `clip-path`.

| Effet | Mise en œuvre | Garde-fous |
|---|---|---|
| Grain de pellicule | petite texture SVG ou PNG hébergée sur le site, en `background` d'un pseudo-élément fixe, opacité 3 à 6 % | ne gêne pas la lecture ; jamais par-dessus une photo en grand |
| Vignettage | `radial-gradient` sombre sur les bords d'une section ou d'un cadre photo | le centre de la photo reste intact |
| Lampe qui vacille | `@keyframes` sur l'opacité d'une lueur (voir `hero-lamp`), irrégulier et lent | **jamais plus de 3 variations fortes par seconde** (WCAG 2.3.1, risque de crise d'épilepsie) |
| Encre qui coule | `clip-path` ou `mask` animé une seule fois (voir `hero-drip`, rideau du menu) | ne se répète pas en boucle autour du texte |
| Couture | trait en pointillés qui se « coud » au survol ou au défilement (voir `.stitched`, `thread-sew`) | lien et focus clavier restent visibles |
| Regard | l'œil suit le pointeur (voir `public-nav.js`), comme les yeux du squelette du pied de page (`footer-skeleton.js`, variables `--look-x` / `--look-y` héritées dans le symbole ; le crâne remonte aussi de derrière le rebord avec `--rise`), seulement sur écran avec souris | désactivé sur tactile et en mouvement réduit |
| Apparition | `animation-timeline: view()` (voir `.reveal`), sans JavaScript ; secours en JavaScript (IntersectionObserver) pour les navigateurs qui ne le gèrent pas | le texte est lisible dès qu'il est à l'écran |
| Clous plantés | composant `nail-divider` entre les sections, `data-progress` : une dalle sombre se dessine, les clous tombent du haut et s'y plantent l'un après l'autre (`--d`, chute au carré), des croix inversées apparaissent entre eux ; à l'impact, des fissures partent de la pointe et grandissent trait par trait au défilement (`pathLength="1"` + `stroke-dashoffset`), ramifications un peu après | noir et blanc seulement (os et encre), formes dans `ornaments.svg` ; aucun avant le contact ; gabarit généré par `resources/generators/nail-divider-gen.pl` |
| Planche de flash clouée | la présentation est une feuille de papier fumé (cendre et graphite, à peine éclairée au centre), bords déchirés (`clip-path`), brûlés (ombre intérieure) et ombrés au dotwork (texture du site en masque) ; au défilement elle tombe en se balançant (oscillation amortie avec `cos()`), puis deux clous la fixent d'un coup sec ; un clou « planté » ne montre jamais sa pointe : un seul SVG par clou dont l'origine est le trou (trou, lèvre, ombre et clou dans le même repère, jamais d'éléments HTML alignés séparément), tige rognée sous le trou par `clipPath`, ombre en biais distincte de l'axe de la tige, partie visible qui raccourcit à l'enfoncement | texte à l'encre redéfini dans la feuille (`--color-text`, `--color-ornament`), plus de 6:1 sur toute la zone de texte ; jamais d'aplat clair : le papier se fond dans le noir ; figée et clouée sans JavaScript ou en mouvement réduit |
| Forêt dans le vent | fond de l'accueil en trois couches (ciel et pleine lune, forêt, voile côté texte) : arbres morts du sprite `forest.svg` (générés par script : tronc haut et tordu, chicots) sur trois plans, du gris de la brume au noir du premier plan, chacun balancé depuis son pied (`rotate`, rythme et décalage propres) | ciel sans couleur ; le voile garde le nom lisible ; arbres fixes en mouvement réduit |
| Frisson | élément plein écran ou de bord, déclenché une fois par visite (`sessionStorage`), moins d'une seconde | pas de son, pas plus de 3 variations fortes par seconde, jamais près du contact |
| Scène figée | conteneur haut + étage en `position: sticky`, progression 0 → 1 en variables CSS (`--dilate`, `--plunge`, `--r-name`…), voir la scène d'ouverture `opening.js` / `opening.css` | sans JavaScript ou en mouvement réduit, la section s'affiche normalement ; un élément focalisé au clavier sous la scène fait sauter à sa fin ; 2 écrans de défilement au plus par scène |
| Titre à l'encre | classe `.ink-title` + `data-progress` (descent.css) : le titre passe du flou au net en se resserrant, ses filets s'étirent depuis le centre | utilisé pour les titres de section (présentation, avis, FAQ) |
| Encre mot à mot | `data-ink-words` + `data-progress` (moteur `scroll-scenes.js`) : chaque mot passe de 14 % à 100 % d'opacité dans l'ordre de lecture, entre 85 % et 50 % de la hauteur d'écran | le texte reste du vrai texte ; tout mot au-dessus du milieu de l'écran est entièrement lisible ; réservé aux textes courts (présentation), jamais aux formulaires |
| Grille à l'encre qui monte | galerie en grille façon Instagram (`gallery-grid.css`) : cases carrées, 3 colonnes à 4 px, d'un bord à l'autre sur téléphone ; au survol ou au focus, l'encre monte du bas (`clip-path`) avec le style de la pièce, un filet os encadre la photo, zoom 1,04 ; arrivée des cases en cascade (`@starting-style`) | rien sur la photo au repos ; survol réservé à la souris (`hover: hover`) ; mouvement réduit : bandeau en fondu, sans zoom |
| Agrandissement depuis la case | visionneuse (`gallery/viewer.js`) : l'image part de la case avec le même cadrage carré (échelle « cover » + `clip-path`) et grandit jusqu'à sa place, fond qui s'assombrit, légende et boutons en fondu ; retour vers la case à la fermeture ; pièce suivante en glissé-fondu | la pleine résolution attend la fin de l'animation (aucun saut de taille) ; mouvement réduit ou pièce hors grille : fondu simple |
| Cartes distribuées | `data-progress` sur le carrousel : chaque carte arrive de loin et de profil (`translateZ`, `rotateY`) et se retourne face à nous, l'une après l'autre (`--k`, plafonné à 4), puis le guillemet s'imprime (avis) | le défilement ne fait jamais tourner un carrousel : c'est le visiteur qui décide (flèches, doigt, clavier) |
| Entaille | `data-progress` par question : un trait clair tranche la ligne puis s'estompe, la question sort d'une fente (`overflow: clip` + `translateY`), le chiffre romain (compteur CSS) se forme, la croix tourne en place (FAQ) | la question reste cliquable et dépliable ; chiffre romain décoratif, `aria-hidden` |
| Plaque gravée | contact, apparition calme : la plaque monte de l'ombre (`data-progress-edge="top"`), ses équerres se resserrent, son filet se grave ; chaque champ monte et son cadre se grave (`clip-path` à marges négatives pour le contour de focus) ; le bouton tombe comme un cachet de cire | jamais de frisson au contact ; `:focus-within` affiche aussitôt en entier le champ (et la plaque) atteint au clavier ou au doigt |

Interdits techniques : bibliothèque d'effets ou de shaders chargée depuis un CDN, vidéo en lecture
automatique avec son, canvas ou WebGL lourd sur mobile.

## 4. Contraintes non négociables (CLAUDE.md)

- **Accessibilité** : contrastes du tableau ci-dessus ; focus clavier visible sur tout élément
  interactif ; textes alternatifs ; tout mouvement coupé sous `@media (prefers-reduced-motion: reduce)` ;
  cible tactile d'au moins 44 px.
- **Mobile d'abord** : le trafic vient d'Instagram, donc conçu d'abord pour 375 px, puis élargi.
  Aucun défilement horizontal de la page.
- **Sécurité (CSP)** : aucun script dans la page ni chargé d'un autre domaine (`script-src 'self'`).
  Le JavaScript va dans `www/assets/js/`, le CSS dans `www/assets/css/` ; un attribut `style` reste
  possible pour une valeur calculée (comme `--ratio`).
- **Loi 25** : polices, images et scripts hébergés sur le site ; aucun service tiers (Google Fonts,
  CDN, statistiques) sans validation.
- **Fichiers** : tout CSS ou JavaScript est inclus via `{{ asset('...') }}`, pour vider le cache des
  visiteurs après un déploiement.
- **Bilingue** : le français est la langue par défaut. Tout texte visible s'écrit en français dans
  le template avec le filtre `|t`, sa traduction anglaise va dans `translations/en.php`, et
  `php bin/check-translations.php` doit répondre « OK ». Un texte plus long en anglais ne doit rien
  casser.
- **Performance** : images en WebP avec miniatures (déjà générées à l'upload), chargement différé,
  aucune police ou image lourde ajoutée sans raison.

## 5. Vérification avant de dire « fini »

1. Navigateur à 375 px et à 1280 px, version française **et** `/en/` : rien ne déborde, rien ne se
   chevauche, les photos restent l'élément dominant.
2. Contraste de chaque nouvelle couleur de texte, calculé, pas estimé.
3. Navigation au clavier : chaque élément interactif est atteignable, avec un focus visible.
4. Mouvement réduit activé : plus aucune animation non essentielle.
5. Console du navigateur sans erreur ; `php bin/check-translations.php` à « OK ».
6. Dans le compte rendu, une phrase sur ce que l'effet apporte à l'univers du tatoueur. S'il n'apporte
   rien, le retirer.
