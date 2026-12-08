<?php
declare(strict_types=1);
// Détourage des créatures du tatoueur : retire le papier relié aux bords de la découpe, garde la plus grande forme.
// Usage (dans le conteneur) : php -d memory_limit=1G resources/generators/creatures-cutout.php <dossier des planches> <dossier de sortie>
// Les planches (5.jpg à 8.jpg, envoyées par le client) ne sont pas versionnées ; découpes en pixels de chaque planche ci-dessous.
const PAPER = 182;      // luminosité lissée au-dessus de laquelle on considère que c'est du papier
const SOFT = 150;       // en dessous : opaque ; entre SOFT et PAPER, au contact du papier : semi-transparent
const RADIUS = 3;       // rayon du lissage (moyenne sur 7 × 7 pixels)
const OUT_HEIGHT = 240; // hauteur finale (affichage ~120 px, écrans haute densité)

$crops = [
    'rabbit'   => ['7.jpg', 195, 55, 600, 565],
//     'doll-a'   => ['8.jpg', 40, 125, 430, 380],
    'doll-b'   => ['8.jpg', 445, 60, 540, 590],
//    'horned'   => ['5.jpg', 714, 180, 631, 720],
//    'stitched' => ['6.jpg', 595, 35, 415, 525],
];
$srcDir = $argv[1] ?? __DIR__;
$outDir = $argv[2] ?? __DIR__ . '/out';
@mkdir($outDir, 0775, true);
foreach ($crops as $name => [$file, $cx, $cy, $cw, $ch]) {
    $src = imagecreatefromjpeg("$srcDir/$file");
    $w = $cw; $h = $ch;
    $lum = []; // luminosité par pixel
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $c = imagecolorat($src, $cx + $x, $cy + $y);
            $lum[$y * $w + $x] = (int) (0.299 * (($c >> 16) & 255) + 0.587 * (($c >> 8) & 255) + 0.114 * ($c & 255));
        }
    }
    // Image intégrale pour la moyenne locale (lissage rapide).
    $ii = array_fill(0, ($w + 1) * ($h + 1), 0);
    for ($y = 1; $y <= $h; $y++) {
        $row = 0;
        for ($x = 1; $x <= $w; $x++) { $row += $lum[($y - 1) * $w + $x - 1]; $ii[$y * ($w + 1) + $x] = $ii[($y - 1) * ($w + 1) + $x] + $row; }
    }
    $mean = function (int $x, int $y) use ($ii, $w, $h): float {
        $x0 = max(0, $x - RADIUS); $y0 = max(0, $y - RADIUS); $x1 = min($w, $x + RADIUS + 1); $y1 = min($h, $y + RADIUS + 1);
        $s = $ii[$y1 * ($w + 1) + $x1] - $ii[$y0 * ($w + 1) + $x1] - $ii[$y1 * ($w + 1) + $x0] + $ii[$y0 * ($w + 1) + $x0];
        return $s / (($x1 - $x0) * ($y1 - $y0));
    };
    $smooth = []; for ($i = 0; $i < $w * $h; $i++) { $smooth[$i] = $mean($i % $w, intdiv($i, $w)); }
    // 1. Papier : remplissage depuis les bords sur les zones claires.
    $bg = array_fill(0, $w * $h, false); $stack = [];
    for ($x = 0; $x < $w; $x++) { $stack[] = $x; $stack[] = ($h - 1) * $w + $x; }
    for ($y = 0; $y < $h; $y++) { $stack[] = $y * $w; $stack[] = $y * $w + $w - 1; }
    while ($stack) {
        $i = array_pop($stack);
        if ($bg[$i] || $smooth[$i] < PAPER) { continue; }
        $bg[$i] = true; $x = $i % $w; $y = intdiv($i, $w);
        if ($x > 0) $stack[] = $i - 1; if ($x < $w - 1) $stack[] = $i + 1; if ($y > 0) $stack[] = $i - $w; if ($y < $h - 1) $stack[] = $i + $w;
    }
    // 1 bis. Taches du papier près des bords : seconde passe plus fine (lissage 3 × 3), limitée à une bande de
    // 70 px le long des bords, pour ne jamais atteindre la peau claire au centre des visages.
    $fine = function (int $i) use ($lum, $w, $h): float {
        $x = $i % $w; $y = intdiv($i, $w); $s = 0; $n = 0;
        for ($dy = -1; $dy <= 1; $dy++) { for ($dx = -1; $dx <= 1; $dx++) {
            $xx = $x + $dx; $yy = $y + $dy; if ($xx >= 0 && $xx < $w && $yy >= 0 && $yy < $h) { $s += $lum[$yy * $w + $xx]; $n++; }
        } }
        return $s / $n;
    };
    $stack = [];
    for ($i = 0; $i < $w * $h; $i++) { if ($bg[$i]) { $stack[] = $i; } }
    $seen = $bg;
    while ($stack) {
        $i = array_pop($stack); $x = $i % $w; $y = intdiv($i, $w);
        foreach ([$x > 0 ? $i - 1 : -1, $x < $w - 1 ? $i + 1 : -1, $y > 0 ? $i - $w : -1, $y < $h - 1 ? $i + $w : -1] as $k) {
            if ($k < 0 || $seen[$k]) { continue; }
            $kx = $k % $w; $ky = intdiv($k, $w);
            $band = min($kx, $ky, $w - 1 - $kx) < 70; // bas exclu : c'est la coupe cachée derrière le bouton
            if ($band && $fine($k) >= 150) { $seen[$k] = true; $bg[$k] = true; $stack[] = $k; }
        }
    }
    // Masque ouvert : un pixel n'est gardé que si 60 % de son voisinage 5 × 5 n'est pas du papier.
    $solid = array_fill(0, $w * $h, false);
    for ($y = 2; $y < $h - 2; $y++) {
        for ($x = 2; $x < $w - 2; $x++) {
            $n = 0; for ($dy = -2; $dy <= 2; $dy++) { for ($dx = -2; $dx <= 2; $dx++) { if (!$bg[($y + $dy) * $w + $x + $dx]) $n++; } }
            $solid[$y * $w + $x] = $n >= 15;
        }
    }
    // 3. Plus grande forme restante : les taches isolées du papier disparaissent.
    $label = array_fill(0, $w * $h, 0); $sizes = []; $next = 0;
    for ($i = 0; $i < $w * $h; $i++) {
        if (!$solid[$i] || $label[$i]) { continue; }
        $next++; $size = 0; $stack = [$i]; $label[$i] = $next;
        while ($stack) {
            $j = array_pop($stack); $size++; $x = $j % $w; $y = intdiv($j, $w);
            foreach ([$x > 0 ? $j - 1 : -1, $x < $w - 1 ? $j + 1 : -1, $y > 0 ? $j - $w : -1, $y < $h - 1 ? $j + $w : -1] as $k) {
                if ($k >= 0 && $solid[$k] && !$label[$k]) { $label[$k] = $next; $stack[] = $k; }
            }
        }
        $sizes[$next] = $size;
    }
    arsort($sizes); $keep = array_key_first($sizes);
    // Distance (en pixels, au plus 3) à la forme gardée ; liseré de contour = pixels proches du papier.
    $near = array_fill(0, $w * $h, false);
    for ($i = 0; $i < $w * $h; $i++) {
        if ($label[$i] !== $keep) { continue; }
        $x = $i % $w; $y = intdiv($i, $w);
        for ($dy = -3; $dy <= 3; $dy++) { for ($dx = -3; $dx <= 3; $dx++) {
            $xx = $x + $dx; $yy = $y + $dy;
            if ($xx >= 0 && $xx < $w && $yy >= 0 && $yy < $h) { $near[$yy * $w + $xx] = true; }
        } }
    }
    $out = imagecreatetruecolor($w, $h); imagealphablending($out, false); imagesavealpha($out, true);
    $clear = imagecolorallocatealpha($out, 0, 0, 0, 127); imagefill($out, 0, 0, $clear);
    for ($i = 0; $i < $w * $h; $i++) {
        if (!$near[$i] || $bg[$i]) { continue; }
        $x = $i % $w; $y = intdiv($i, $w); $l = $lum[$i];
        $edge = ($x > 0 && $bg[$i - 1]) || ($x < $w - 1 && $bg[$i + 1]) || ($y > 0 && $bg[$i - $w]) || ($y < $h - 1 && $bg[$i + $w])
            || ($x > 1 && $bg[$i - 2]) || ($x < $w - 2 && $bg[$i + 2]) || ($y > 1 && $bg[$i - 2 * $w]) || ($y < $h - 2 && $bg[$i + 2 * $w]);
        $alpha = $edge ? (int) (127 * max(0, min(1, ($smooth[$i] - SOFT) / (PAPER - SOFT))) * 0.8) : 0;
        imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $l, $l, $l, $alpha));
    }
    $th = OUT_HEIGHT; $tw = (int) round($w * $th / $h);
    $small = imagecreatetruecolor($tw, $th); imagealphablending($small, false); imagesavealpha($small, true);
    imagefill($small, 0, 0, imagecolorallocatealpha($small, 0, 0, 0, 127));
    imagecopyresampled($small, $out, 0, 0, 0, 0, $tw, $th, $w, $h);
    imagewebp($small, "$outDir/creature-$name.webp", 82);
    printf("%-9s %dx%d -> %dx%d, %d formes, gardée %d px\n", $name, $w, $h, $tw, $th, count($sizes), $sizes[$keep]);
}
