<?php
declare(strict_types=1);
// Fond du site : chaque planche du tatoueur devient un calque d'encre au trait (couleur os, transparence = noirceur
// des traits les plus noirs) ; le papier, les aplats gris et les bords tachés disparaissent.
// Usage (dans le conteneur) : php -d memory_limit=1G resources/generators/backdrop-ink.php <dossier des planches> <dossier de sortie>
// Les planches (5.jpg à 8.jpg, envoyées par le client) ne sont pas versionnées.
// Hauteur du fichier = 4,6 × le dessin : le vide en dessous laisse les quatre dessins se suivre dans une colonne, sans se
// chevaucher (décalés d'un quart de motif, backdrop.css et backdrop.js). Fichier : 358 × 2576 px.
const DRAWING_HEIGHT = 560;
const TILE_FACTOR = 4.6;
const INK_DARKEST = 100; // luminosité au-dessus de laquelle le trait est ignoré (aplats gris, papier)
const INK_RANGE = 70;    // de INK_DARKEST - INK_RANGE (opaque) à INK_DARKEST (transparent)

$srcDir = $argv[1] ?? __DIR__;
$outDir = $argv[2] ?? __DIR__ . '/out';
@mkdir($outDir, 0775, true);

foreach ([5, 6, 7, 8] as $n) {
    $src = imagecreatefromjpeg("$srcDir/$n.jpg");
    $w = imagesx($src);
    $h = imagesy($src);
    // Bords tachés de la planche exclus.
    $cx = (int) ($w * 0.12); $cy = (int) ($h * 0.08); $cw = (int) ($w * 0.76); $ch = (int) ($h * 0.84);
    $outW = (int) round($cw * DRAWING_HEIGHT / $ch);
    $small = imagecreatetruecolor($outW, DRAWING_HEIGHT);
    imagecopyresampled($small, $src, 0, 0, $cx, $cy, $outW, DRAWING_HEIGHT, $cw, $ch);

    $out = imagecreatetruecolor($outW, (int) (DRAWING_HEIGHT * TILE_FACTOR));
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
    for ($y = 0; $y < DRAWING_HEIGHT; $y++) {
        for ($x = 0; $x < $outW; $x++) {
            $c = imagecolorat($small, $x, $y);
            $lum = 0.299 * (($c >> 16) & 255) + 0.587 * (($c >> 8) & 255) + 0.114 * ($c & 255);
            $ink = max(0.0, min(1.0, (INK_DARKEST - $lum) / INK_RANGE));
            imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, 232, 226, 214, 127 - (int) round($ink * 127)));
        }
    }
    imagewebp($out, "$outDir/backdrop-$n.webp", 60);
    printf("backdrop-%d.webp %dx%d %d Ko\n", $n, $outW, imagesy($out), (int) round(filesize("$outDir/backdrop-$n.webp") / 1024));
}
