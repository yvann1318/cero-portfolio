<?php

declare(strict_types=1);

// Applique en base les textes de resources/legal/ (source unique, versionnée), sans toucher au reste du contenu.
// La version précédente reste récupérable (previous_content_html).
require_once __DIR__ . '/../config/bootstrap.php';

use App\Config\Database;
use App\Repository\PageContentRepository;
use App\Security\HtmlSanitizer;

$pages = [
    'mentions-legales' => 'Mentions légales',
    'politique-de-confidentialite' => 'Politique de confidentialité',
];

$pdo = Database::connect();
$repository = new PageContentRepository($pdo);
$sanitizer = new HtmlSanitizer();

foreach ($pages as $slug => $title) {
    $source = __DIR__ . "/../resources/legal/{$slug}.html";
    $html = is_file($source) ? file_get_contents($source) : false;
    if ($html === false) {
        fwrite(STDERR, "Fichier introuvable : {$source}\n");
        exit(1);
    }

    // Même liste blanche que l'éditeur de l'admin : le rendu public passe par |raw.
    $clean = $sanitizer->sanitize($html);

    if ($repository->findBySlug($slug) === null) {
        $pdo->prepare('INSERT INTO pages_content (slug, title, content_html) VALUES (:slug, :title, :html)')
            ->execute(['slug' => $slug, 'title' => $title, 'html' => $clean]);
        echo "{$slug} : créée\n";
        continue;
    }

    $repository->update($slug, $title, $clean);
    echo "{$slug} : mise à jour\n";
}
