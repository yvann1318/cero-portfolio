<?php

declare(strict_types=1);

namespace App\Http;

// Message de confirmation affiché une seule fois après une redirection (« Avis approuvé », etc.).
final class Flash
{
    private const SESSION_KEY = 'admin_flash';

    public static function set(string $message, string $type = 'success'): void
    {
        $_SESSION[self::SESSION_KEY] = ['message' => $message, 'type' => $type === 'error' ? 'error' : 'success'];
    }

    /** @return array{message: string, type: string}|null */
    public static function pull(): ?array
    {
        $raw = $_SESSION[self::SESSION_KEY] ?? null;
        unset($_SESSION[self::SESSION_KEY]);

        if (!is_array($raw) || !is_string($raw['message'] ?? null) || !is_string($raw['type'] ?? null)) {
            return null;
        }

        return ['message' => $raw['message'], 'type' => $raw['type']];
    }
}
