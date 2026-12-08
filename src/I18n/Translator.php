<?php

declare(strict_types=1);

namespace App\I18n;

/**
 * Le français est écrit directement dans les templates et sert de clé ; translations/en.php donne l'anglais.
 * Traduction manquante : le français s'affiche, jamais une page cassée.
 */
final class Translator
{
    /** @var array<string, string>|null */
    private static ?array $english = null;

    /** @param array<string, string|int> $params remplacements, par exemple ['%name%' => 'Cero'] */
    public static function translate(string $french, array $params = []): string
    {
        $text = Locale::current() === Locale::EN ? (self::english()[$french] ?? $french) : $french;

        return strtr($text, array_map('strval', $params));
    }

    /** @return array<string, string> */
    public static function english(): array
    {
        if (self::$english === null) {
            $catalog = require __DIR__ . '/../../translations/en.php';
            self::$english = is_array($catalog) ? $catalog : [];
        }

        return self::$english;
    }
}
