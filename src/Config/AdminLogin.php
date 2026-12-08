<?php

declare(strict_types=1);

namespace App\Config;

/**
 * Adresse secrète de la page de connexion (ADMIN_LOGIN_PATH dans .env) : absente du code et du dépôt.
 * Valeur absente ou trop facile à deviner : la connexion est désactivée plutôt que servie à une adresse prévisible.
 */
final class AdminLogin
{
    private const PATTERN = '#^/[a-z0-9-]{12,64}$#';

    public static function path(): ?string
    {
        $path = $_ENV['ADMIN_LOGIN_PATH'] ?? '';
        if (!is_string($path) || preg_match(self::PATTERN, $path) !== 1 || str_starts_with($path, '/admin')) {
            return null;
        }

        return $path;
    }
}
