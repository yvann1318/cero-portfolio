<?php

declare(strict_types=1);

namespace App\Http;

// Bilan d'import gardé en session : il cumule les envois successifs (une photo par requête côté JS) jusqu'à son affichage.
final class UploadReport
{
    private const SESSION_KEY = 'galerie_report';

    /** @param list<string> $errors */
    public static function record(int $added, array $errors): void
    {
        $current = self::read();
        $_SESSION[self::SESSION_KEY] = [
            'added' => $current['added'] + $added,
            'errors' => [...$current['errors'], ...$errors],
        ];
    }

    /** @return array{added: int, errors: list<string>}|null */
    public static function pull(): ?array
    {
        $report = self::read();
        unset($_SESSION[self::SESSION_KEY]);

        return $report['added'] === 0 && $report['errors'] === [] ? null : $report;
    }

    /** @return array{added: int, errors: list<string>} */
    private static function read(): array
    {
        $raw = $_SESSION[self::SESSION_KEY] ?? null;
        $added = is_array($raw) && is_int($raw['added'] ?? null) ? $raw['added'] : 0;
        $errors = is_array($raw) && is_array($raw['errors'] ?? null)
            ? array_values(array_filter($raw['errors'], 'is_string'))
            : [];

        return ['added' => $added, 'errors' => $errors];
    }
}
