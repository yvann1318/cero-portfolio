<?php

declare(strict_types=1);

namespace App\I18n;

/**
 * Langue de la page, déduite de l'adresse : le français à la racine, l'anglais sous /en/.
 * Charte de la langue française : le français reste la langue par défaut et ne passe jamais après l'anglais.
 */
final class Locale
{
    public const FR = 'fr';
    public const EN = 'en';

    // Adresse anglaise => route interne (française). Une adresse anglaise absente d'ici répond 404.
    private const EN_PATHS = [
        '/' => '/',
        '/reviews' => '/avis',
        '/privacy-policy' => '/politique-de-confidentialite',
        '/legal-notice' => '/mentions-legales',
        '/gallery/pieces' => '/galerie/pieces',
        '/contact' => '/contact',
    ];

    private const NOT_FOUND = '/__introuvable';

    private static string $current = self::FR;

    private static string $internalPath = '/';

    // Fixe la langue d'après l'adresse demandée et renvoie le chemin de la route interne à exécuter.
    public static function resolve(string $requestPath): string
    {
        if ($requestPath === '/en' || str_starts_with($requestPath, '/en/')) {
            self::$current = self::EN;
            $englishPath = substr($requestPath, 3);
            self::$internalPath = self::EN_PATHS[$englishPath === '' ? '/' : $englishPath] ?? self::NOT_FOUND;
        } else {
            self::$current = self::FR;
            self::$internalPath = $requestPath;
        }

        return self::$internalPath;
    }

    public static function current(): string
    {
        return self::$current;
    }

    public static function htmlLang(): string
    {
        return self::$current === self::EN ? 'en-CA' : 'fr-CA';
    }

    // Adresse publique d'une route interne (fragment et paramètres conservés), dans la langue courante ou demandée.
    public static function url(string $internalUrl, ?string $locale = null): string
    {
        if (($locale ?? self::$current) === self::FR) {
            return $internalUrl;
        }

        $cut = strcspn($internalUrl, '?#');
        $path = substr($internalUrl, 0, $cut);
        $englishPath = array_search($path === '' ? '/' : $path, self::EN_PATHS, true);

        return '/en' . ($englishPath === false ? $path : $englishPath) . substr($internalUrl, $cut);
    }

    // La même page dans une autre langue (bouton de langue, balises hreflang).
    public static function alternateUrl(string $locale, bool $keepQuery = false): string
    {
        $query = $_SERVER['QUERY_STRING'] ?? '';
        $suffix = $keepQuery && is_string($query) && $query !== '' ? '?' . $query : '';

        return self::url(self::$internalPath . $suffix, $locale);
    }
}
