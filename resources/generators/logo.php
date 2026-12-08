<?php

declare(strict_types=1);

// Logo « Cero » du tatoueur (trait blanc sur fond noir, resources/brand/logo-cero-source.png, non publié : œuvre de l'artiste) :
// - www/assets/images/logo-cero.webp : détouré (luminosité → opacité), couleur os du site, pour l'accueil ;
// - www/assets/images/icon-192.png : icône d'onglet et d'écran d'accueil, logo os sur disque noir, transparent autour
//   (le disque le garde lisible sur un onglet clair).
// Usage (dans le conteneur) : php resources/generators/logo.php

const BONE = [232, 226, 214];   // --color-text (tokens.css)
const INK = [10, 10, 10];       // --color-bg
const THRESHOLD = 40;           // luminosité au-dessus de laquelle un pixel fait partie du trait (recadrage)
const LOGO_WIDTH = 900;         // affiché jusqu'à 26rem (416 px) : ~2x pour les écrans haute densité
const ICON_SIZE = 192;
// Largeur du logo / diamètre : ses coins (rapport ~1,4) restent dans le cercle avec une petite marge.
const ICON_LOGO_RATIO = 0.74;
const SUPERSAMPLE = 4;          // disque dessiné 4x plus grand puis réduit : bord lissé (GD ne lisse pas les ellipses)

$root = dirname(__DIR__, 2);
$source = imagecreatefrompng($root . '/resources/brand/logo-cero-source.png');
if ($source === false) {
    fwrite(STDERR, "Source illisible.\n");
    exit(1);
}

// Recadrage au plus près du trait, pour que la taille CSS corresponde au logo et pas au fond noir.
$width = imagesx($source);
$height = imagesy($source);
[$left, $top, $right, $bottom] = [$width, $height, 0, 0];
for ($y = 0; $y < $height; $y++) {
    for ($x = 0; $x < $width; $x++) {
        if ((imagecolorat($source, $x, $y) >> 8 & 0xFF) > THRESHOLD) {
            [$left, $top, $right, $bottom] = [min($left, $x), min($top, $y), max($right, $x), max($bottom, $y)];
        }
    }
}
$cropWidth = $right - $left + 1;
$cropHeight = $bottom - $top + 1;

// Redimensionné en niveaux de gris d'abord, puis chaque pixel devient de l'os dont l'opacité suit la luminosité :
// les bords granuleux du trait restent doux sur n'importe quel fond.
$cutout = function (int $targetWidth) use ($source, $left, $top, $cropWidth, $cropHeight): GdImage {
    $targetHeight = (int) round($cropHeight * $targetWidth / $cropWidth);
    $gray = imagecreatetruecolor($targetWidth, $targetHeight);
    imagecopyresampled($gray, $source, 0, 0, $left, $top, $targetWidth, $targetHeight, $cropWidth, $cropHeight);

    $out = imagecreatetruecolor($targetWidth, $targetHeight);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    for ($y = 0; $y < $targetHeight; $y++) {
        for ($x = 0; $x < $targetWidth; $x++) {
            $light = imagecolorat($gray, $x, $y) >> 8 & 0xFF;
            $alpha = 127 - intdiv($light * 127, 255);
            imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, BONE[0], BONE[1], BONE[2], $alpha));
        }
    }

    return $out;
};

$logo = $cutout(LOGO_WIDTH);
imagewebp($logo, $root . '/www/assets/images/logo-cero.webp', 90);

$big = ICON_SIZE * SUPERSAMPLE;
$disc = imagecreatetruecolor($big, $big);
imagealphablending($disc, false);
imagefill($disc, 0, 0, imagecolorallocatealpha($disc, 0, 0, 0, 127));
imagefilledellipse($disc, intdiv($big, 2), intdiv($big, 2), $big, $big, imagecolorallocate($disc, INK[0], INK[1], INK[2]));

$icon = imagecreatetruecolor(ICON_SIZE, ICON_SIZE);
imagealphablending($icon, false);
imagesavealpha($icon, true);
imagecopyresampled($icon, $disc, 0, 0, 0, 0, ICON_SIZE, ICON_SIZE, $big, $big);

$mark = $cutout((int) round(ICON_SIZE * ICON_LOGO_RATIO));
imagealphablending($icon, true);
imagecopy($icon, $mark, intdiv(ICON_SIZE - imagesx($mark), 2), intdiv(ICON_SIZE - imagesy($mark), 2), 0, 0, imagesx($mark), imagesy($mark));
imagepng($icon, $root . '/www/assets/images/icon-192.png', 9);

printf("logo-cero.webp : %d x %d\nicon-192.png : %d x %d\n", imagesx($logo), imagesy($logo), ICON_SIZE, ICON_SIZE);
