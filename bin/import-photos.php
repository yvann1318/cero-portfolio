<?php

declare(strict_types=1);

// Import en lot des photos d'un dossier déposé sur le serveur (par SFTP), sans passer par le back-office.
// Usage : php bin/import-photos.php <dossier> <sous-catégorie>
// Chaque photo subit les contrôles et le traitement d'un envoi depuis l'admin (type réel, taille, ré-encodage WebP,
// nom aléatoire), puis le fichier d'origine part dans <dossier>/importees/ : relancer la commande ne crée aucun doublon.

require_once __DIR__ . '/../config/bootstrap.php';

use App\Config\Database;
use App\Domain\Gallery\Style;
use App\Image\ImageProcessor;
use App\Repository\GalleryImageRepository;
use App\Repository\StyleRepository;
use App\Security\UploadValidator;

$dir = rtrim($argv[1] ?? '', '/');
$slug = $argv[2] ?? '';

$pdo = Database::connect();
$styles = (new StyleRepository($pdo))->findAll();
$matching = array_values(array_filter($styles, static fn (Style $style): bool => $style->slug === $slug));

if ($dir === '' || !is_dir($dir) || $matching === []) {
    $slugs = implode(', ', array_map(static fn (Style $style): string => $style->slug, $styles));
    fwrite(STDERR, "Usage : php bin/import-photos.php <dossier> <sous-catégorie>\nSous-catégories : {$slugs}\n");
    exit(1);
}
$style = $matching[0];

$doneDir = $dir . '/importees';
if (!is_dir($doneDir) && !mkdir($doneDir, 0700)) {
    fwrite(STDERR, "Impossible de créer {$doneDir}.\n");
    exit(1);
}

// Ordre naturel des noms (photo2 avant photo10) : c'est l'ordre d'affichage dans la galerie.
$names = array_values(array_filter(
    scandir($dir) ?: [],
    static fn (string $name): bool => $name[0] !== '.' && is_file($dir . '/' . $name),
));
natcasesort($names);

$validator = new UploadValidator();
$processor = new ImageProcessor(__DIR__ . '/../www/uploads');
$gallery = new GalleryImageRepository($pdo);
$added = 0;
$refused = 0;

foreach ($names as $name) {
    $path = $dir . '/' . $name;
    try {
        $validator->validate($path, (int) filesize($path), UPLOAD_ERR_OK);
        $gallery->create($style->id, $processor->process($path));
        rename($path, $doneDir . '/' . $name);
        $added++;
        echo "ajoutée  {$name}\n";
    } catch (Throwable $e) {
        // Une photo refusée n'arrête pas l'import : elle reste dans le dossier, avec la raison affichée.
        $refused++;
        echo "REFUSÉE  {$name} : {$e->getMessage()}\n";
    }
}

echo "\n{$added} photo(s) ajoutée(s) dans « {$style->name} » ({$style->category}), {$refused} refusée(s).\n";
exit($refused > 0 ? 1 : 0);
