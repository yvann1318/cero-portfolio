<?php

declare(strict_types=1);

namespace App\Config;

use DateTimeImmutable;

// Identité stable du tatoueur (pas du contenu éditorial) : le back-office ne la gère pas.
final class Site
{
    public const NAME = 'Cero';
    // Nom affiché (titres, données structurées, pied de page), confirmé : le tatoueur exerce sous son seul nom d'artiste.
    public const BRAND = 'Cero';
    public const REGION = 'Montréal';
    public const TATTOOING_SINCE = 2011;
    public const INSTAGRAM_HANDLE = '_cero_ttt';
    public const INSTAGRAM_URL = 'https://www.instagram.com/_cero_ttt/';

    // Avis clients masqués partout (site, admin, plan du site) : renvoyer true pour les réactiver, rien n'a été supprimé.
    // En les réactivant, remettre aussi leurs passages dans resources/legal/politique-de-confidentialite*.html (historique git).
    public static function reviewsEnabled(): bool
    {
        return false;
    }

    // Calculé plutôt que stocké : le compteur ne devient jamais périmé.
    public static function yearsOfExperience(?DateTimeImmutable $today = null): int
    {
        $year = (int) ($today ?? new DateTimeImmutable())->format('Y');

        return max(1, $year - self::TATTOOING_SINCE);
    }

    // Adresse publique (SITE_URL), sans barre finale : canoniques, Open Graph, sitemap.
    public static function url(): string
    {
        $url = $_ENV['SITE_URL'] ?? '';

        return rtrim(is_string($url) ? $url : '', '/');
    }

    /** @return array<string, string|int|bool> */
    public static function forTemplates(): array
    {
        return [
            'name' => self::NAME,
            'brand' => self::BRAND,
            'url' => self::url(),
            'region' => self::REGION,
            'yearsOfExperience' => self::yearsOfExperience(),
            'instagramHandle' => self::INSTAGRAM_HANDLE,
            'instagramUrl' => self::INSTAGRAM_URL,
            'reviewsEnabled' => self::reviewsEnabled(),
        ];
    }
}
