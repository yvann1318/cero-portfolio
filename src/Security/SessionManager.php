<?php

declare(strict_types=1);

namespace App\Security;

final class SessionManager
{
    public const COOKIE_NAME = 'cero_session';

    private const IDLE_TIMEOUT_SECONDS = 1800;

    // Plafond total, même avec de l'activité : une session oubliée ouverte ne dure jamais plus de 8 heures.
    private const MAX_LIFETIME_SECONDS = 8 * 3600;

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Mode strict : un identifiant de session inventé ou déjà détruit est refusé, PHP en crée un neuf.
        ini_set('session.use_strict_mode', '1');
        session_name(self::COOKIE_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => ($_ENV['APP_ENV'] ?? 'production') !== 'local',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        session_start();

        $this->enforceTimeouts();
    }

    // Appelée à la connexion : nouvel identifiant, et les 8 heures maximum se comptent à partir de ce moment.
    public function regenerate(): void
    {
        session_regenerate_id(true);
        $_SESSION['created_at'] = time();
    }

    public function destroy(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    private function enforceTimeouts(): void
    {
        $now = time();
        $lastActivity = $_SESSION['last_activity'] ?? null;
        $createdAt = $_SESSION['created_at'] ?? null;

        $idle = is_int($lastActivity) && ($now - $lastActivity) > self::IDLE_TIMEOUT_SECONDS;
        $tooOld = is_int($createdAt) && ($now - $createdAt) > self::MAX_LIFETIME_SECONDS;

        if ($idle || $tooOld) {
            $this->destroy();
            session_start();
            // Nouvel identifiant : celui de la session expirée ne doit plus rien ouvrir.
            session_regenerate_id(true);
        }

        $_SESSION['created_at'] ??= $now;
        $_SESSION['last_activity'] = $now;
    }
}
