<?php

declare(strict_types=1);

namespace App\I18n;

use App\Domain\Page\PageContent;
use App\Security\HtmlSanitizer;

/**
 * Pages légales en anglais : traductions faites à la main et versionnées (resources/legal/*.en.html), jamais
 * automatiques, car une traduction approximative peut changer le sens d'un texte juridique.
 * Charte de la langue française : la version française reste officielle.
 */
final class EnglishLegalPages
{
    private const TITLES = [
        'mentions-legales' => 'Legal notice',
        'politique-de-confidentialite' => 'Privacy policy',
    ];

    private const NOTICE = '<p><em>This is a translation provided for convenience. In case of discrepancy, the French version prevails.</em></p>';

    public static function apply(?PageContent $page): ?PageContent
    {
        if ($page === null || !isset(self::TITLES[$page->slug])) {
            return $page;
        }

        $file = __DIR__ . '/../../resources/legal/' . $page->slug . '.en.html';
        $html = is_file($file) ? file_get_contents($file) : false;
        if ($html === false) {
            error_log('Traduction anglaise introuvable, page légale affichée en français : ' . $file);

            return $page;
        }

        // Même liste blanche que l'éditeur : le rendu public passe par |raw.
        return $page->withText(self::TITLES[$page->slug], (new HtmlSanitizer())->sanitize(self::NOTICE . $html));
    }
}
