<?php

declare(strict_types=1);

namespace App\Config;

use DateTimeInterface;
use App\Domain\Gallery\GalleryImage;
use App\I18n\Locale;
use App\I18n\Translator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class View
{
    private const PUBLIC_DIR = __DIR__ . '/../../www';

    private const MONTHS = [
        'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
    ];

    private const MONTHS_EN = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December',
    ];

    private static ?Environment $twig = null;

    public static function environment(): Environment
    {
        if (self::$twig === null) {
            $loader = new FilesystemLoader(__DIR__ . '/../../templates');
            self::$twig = new Environment($loader, [
                'cache' => __DIR__ . '/../../var/cache/twig',
                'autoescape' => 'html',
                'strict_variables' => true,
                'auto_reload' => true,
            ]);
            self::$twig->addFunction(new TwigFunction('asset', [self::class, 'versionedAsset']));
            self::$twig->addFilter(new TwigFilter('t', [Translator::class, 'translate']));
            self::$twig->addFunction(new TwigFunction('url', [Locale::class, 'url']));
            self::$twig->addFunction(new TwigFunction('alternate_url', [Locale::class, 'alternateUrl']));
            self::$twig->addFunction(new TwigFunction('lang', [Locale::class, 'current']));
            self::$twig->addFunction(new TwigFunction('html_lang', [Locale::class, 'htmlLang']));
            self::$twig->addFunction(new TwigFunction('image_alt', [self::class, 'imageAlt']));
            self::$twig->addFunction(new TwigFunction('image_label', [self::class, 'imageLabel']));
            self::$twig->addGlobal('site', Site::forTemplates());
            self::$twig->addFilter(new TwigFilter('month_year', [self::class, 'monthYear']));
            self::$twig->addFilter(new TwigFilter('date_long', [self::class, 'longDate']));
            self::$twig->addFunction(new TwigFunction('image_ratio', [self::class, 'imageRatio']));
        }

        return self::$twig;
    }

    /** @param array<string, mixed> $context */
    public static function render(string $template, array $context = []): string
    {
        return self::environment()->render($template, $context);
    }

    // Mois en toutes lettres (« septembre 2026 ») sans l'extension intl, absente de l'image Docker.
    public static function monthYear(DateTimeInterface $date): string
    {
        $months = Locale::current() === Locale::EN ? self::MONTHS_EN : self::MONTHS;

        return $months[(int) $date->format('n') - 1] . ' ' . $date->format('Y');
    }

    // « 3 novembre 2026 » ; le 1er du mois s'écrit « 1er », comme en français.
    public static function longDate(DateTimeInterface $date): string
    {
        $day = (int) $date->format('j');
        if (Locale::current() === Locale::EN) {
            return self::MONTHS_EN[(int) $date->format('n') - 1] . ' ' . $day . ', ' . $date->format('Y');
        }

        return ($day === 1 ? '1er' : (string) $day) . ' ' . self::monthYear($date);
    }

    // Texte alternatif dans la langue de la page (GalleryImage::$altText reste en français pour l'admin).
    public static function imageAlt(?GalleryImage $image): string
    {
        $label = self::imageLabel($image);

        return $label !== '' ? $label : Translator::translate('Réalisation');
    }

    // « Tatouage – Grand format » : catégorie et sous-catégorie traduites ; vide pour une photo non classée.
    public static function imageLabel(?GalleryImage $image): string
    {
        if ($image === null || $image->categoryName === null || $image->styleName === null) {
            return '';
        }

        return Translator::translate($image->categoryName) . ' – ' . Translator::translate($image->styleName);
    }

    /**
     * Ratio largeur / hauteur lu dans l'en-tête du fichier : la grille réserve la place exacte (pas de décalage au
     * chargement) et affiche la photo entière. Borné pour qu'un panorama ou une bande verticale ne casse pas la rangée.
     */
    public static function imageRatio(string $path): float
    {
        static $cache = [];
        if (!isset($cache[$path])) {
            $file = self::PUBLIC_DIR . $path;
            $size = is_file($file) ? getimagesize($file) : false;
            $ratio = $size !== false && $size[1] > 0 ? $size[0] / $size[1] : 0.8;
            $cache[$path] = round(max(0.4, min(2.5, $ratio)), 4);
        }

        return $cache[$path];
    }

    // Fichier absent (typo, upload FTP partiel) : URL sans version plutôt qu'une page en erreur 500.
    public static function versionedAsset(string $path): string
    {
        $file = self::PUBLIC_DIR . $path;
        $modifiedAt = is_file($file) ? filemtime($file) : false;

        return $modifiedAt === false ? $path : $path . '?v=' . $modifiedAt;
    }
}
