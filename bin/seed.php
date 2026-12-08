<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

use App\Config\Database;

$pdo = Database::connect();

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['gallery_images', 'pages_content', 'reviews', 'contact_messages', 'faq_items'] as $table) {
    $pdo->exec("TRUNCATE TABLE {$table}");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

// Sous-catégories créées par la migration 0018 : on retrouve leur id par le slug.
$styles = $pdo->query('SELECT slug, id FROM styles');
if ($styles === false) {
    throw new RuntimeException('Impossible de lire les sous-catégories : la migration 0018 est-elle appliquée ?');
}
$styleIds = $styles->fetchAll(PDO::FETCH_KEY_PAIR);

$insertImage = $pdo->prepare(
    'INSERT INTO gallery_images (style_id, filename, position) VALUES (:style_id, :filename, :position)'
);
$images = [
    ['tattoo', 'seed-dotwork-1.webp'],
    ['tatouage-grand-format', 'seed-blackwork-1.webp'],
    ['concept', 'seed-horreur-1.webp'],
];
foreach ($images as $i => [$style, $filename]) {
    $insertImage->execute([
        'style_id' => $styleIds[$style],
        'filename' => $filename,
        'position' => $i,
    ]);
}

$insertPage = $pdo->prepare(
    'INSERT INTO pages_content (slug, title, content_html) VALUES (:slug, :title, :content_html)'
);
foreach (
    [
        ['accueil', 'Cero Tattoo', '<p>Tatouage gothique, dark et horreur — basé au Québec.</p>'],
        ['presentation', 'Présentation', '<p>Texte de présentation à remplacer par le vrai contenu.</p>'],
        // Textes légaux : source unique dans resources/legal/, aussi appliquée par bin/update-legal-pages.php.
        ['mentions-legales', 'Mentions légales', (string) file_get_contents(__DIR__ . '/../resources/legal/mentions-legales.html')],
        [
            'politique-de-confidentialite',
            'Politique de confidentialité',
            (string) file_get_contents(__DIR__ . '/../resources/legal/politique-de-confidentialite.html'),
        ],
    ] as [$slug, $title, $html]
) {
    $insertPage->execute(['slug' => $slug, 'title' => $title, 'content_html' => $html]);
}

$faqItemRepository = new App\Repository\FaqItemRepository($pdo);
foreach (
    [
        ['Quel âge faut-il avoir pour se faire tatouer ?', "Il faut avoir 18 ans. Une pièce d'identité avec photo est demandée le jour du rendez-vous."],
        ['Faut-il verser un dépôt ?', "Oui, un dépôt confirme le rendez-vous. Il est déduit du prix final.\n\nLe montant et les conditions sont précisés lors de la prise de contact."],
        ['Comment prendre soin de mon tatouage ?', "Les consignes de soin sont expliquées en détail après la séance. En résumé : garder la zone propre, ne pas gratter, et éviter le soleil et la baignade pendant la cicatrisation."],
    ] as [$question, $answer]
) {
    $faqItemRepository->create($question, $answer);
}

$insertReview = $pdo->prepare(
    'INSERT INTO reviews (author_name, body, status) VALUES (:author_name, :body, :status)'
);
foreach (
    [
        ['Alex', 'Super expérience, travail incroyable.', 'approved'],
        ['Sam', 'Très content du résultat.', 'approved'],
        ['Jordan', 'En attente de modération.', 'pending'],
    ] as [$name, $body, $status]
) {
    $insertReview->execute(['author_name' => $name, 'body' => $body, 'status' => $status]);
}

$insertMessage = $pdo->prepare(
    'INSERT INTO contact_messages (name, email, message, consent_at, received_at, delete_after) '
        . 'VALUES (:name, :email, :message, NOW(), NOW(), DATE_ADD(NOW(), INTERVAL 1 YEAR))'
);
$insertMessage->execute([
    'name' => 'Test Client',
    'email' => 'test@example.com',
    'message' => 'Bonjour, je souhaiterais un devis pour un avant-bras.',
]);

echo "Seed terminé.\n";
